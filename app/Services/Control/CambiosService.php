<?php

namespace App\Services\Control;

use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use Closure;

/**
 * Trámite de las solicitudes de cambio: registrada → en análisis → aprobada o rechazada (spec 008, FR-006 a FR-009;
 * research D-01, D-02, D-12). Cada paso y su entrada en la bitácora van en la misma transacción.
 */
class CambiosService
{
    private const CAMPOS = ['titulo', 'descripcion', 'justificacion'];

    private const SIN_ANALIZAR = ['alcance' => '', 'cronograma_dias' => 0, 'costo_centavos' => 0, 'riesgos' => '', 'calidad' => ''];

    public function __construct(
        private readonly ReglasControl $reglas,
        private readonly AplicacionCambio $aplicacion,
        private readonly EntregablesControl $entregables,
        private readonly Auditoria $auditoria,
    ) {}

    /** @param  array{titulo: string, descripcion: string, justificacion: string}  $datos */
    public function registrar(Proyecto $proyecto, array $datos): SolicitudCambio
    {
        return $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) use ($datos) {
            $this->reglas->exigir('cambio', $this->reglas->lineasBase($proyecto));

            $solicitud = SolicitudCambio::query()->create([
                ...$datos,
                'proyecto_id' => $proyecto->id,
                'codigo' => $this->codigoSiguiente($proyecto),
                'lineas_afectadas' => [],
                'impacto' => self::SIN_ANALIZAR,
                'estado' => EstadoSolicitudCambio::Registrada,
                'solicitada_por' => EntregablesDeFase::actor(),
                'solicitada_en' => now(),
                'decision' => null,
                'lineas_base_generadas' => [],
            ]);
            $this->anotar($solicitud, 'control.cambio.registrado', 'Registro de una solicitud de cambio', Cambios::entre([], $datos, self::CAMPOS));
            $this->entregables->revisarCambios($proyecto);

            return $solicitud;
        });
    }

    /** @param  array{titulo: string, descripcion: string, justificacion: string}  $datos */
    public function editar(SolicitudCambio $solicitud, array $datos): void
    {
        $this->tramitar($solicitud, $this->reglas->editarCambio(...), function (SolicitudCambio $solicitud) use ($datos) {
            $cambios = Cambios::entre($solicitud->only(self::CAMPOS), $datos, self::CAMPOS);
            $solicitud->update($datos);
            if ($cambios !== []) {
                $this->anotar($solicitud, 'control.cambio.editado', 'Edición de una solicitud de cambio', $cambios);
            }
        });
    }

    /**
     * @param  list<TipoLineaBase>  $lineas
     * @param  array{alcance: string, cronograma_dias: int, costo_centavos: int, riesgos: string, calidad: string}  $impacto
     */
    public function analizar(SolicitudCambio $solicitud, array $lineas, array $impacto): void
    {
        $this->tramitar($solicitud, $this->reglas->editarCambio(...), function (SolicitudCambio $solicitud) use ($lineas, $impacto) {
            $campos = ['estado', 'lineas_afectadas', 'impacto'];
            $antes = $solicitud->only($campos);
            $solicitud->update(['estado' => EstadoSolicitudCambio::EnAnalisis, 'lineas_afectadas' => $lineas, 'impacto' => $impacto]);
            $this->anotar($solicitud, 'control.cambio.analizado', 'Análisis de impacto de una solicitud de cambio', Cambios::entre($antes, $solicitud->only($campos), $campos));
        });
    }

    /**
     * @param  array{comentario: string, elemento_id: string|null, elemento_nombre: string|null, actividades: list<string>, actividad_costo_id: string|null, categoria: string|null}  $datos
     */
    public function aprobar(SolicitudCambio $solicitud, array $datos): void
    {
        $this->tramitar($solicitud, $this->reglas->decidirCambio(...), function (SolicitudCambio $solicitud) use ($datos) {
            $versiones = $this->aplicacion->aplicar($solicitud, $datos);
            $this->decidir($solicitud, EstadoSolicitudCambio::Aprobada, $datos['comentario'], $versiones);

            foreach ($versiones as $version) {
                $this->auditoria->registrar(
                    'control.linea_base.versionada',
                    'Versión nueva de una línea base',
                    new ElementoAuditado('Línea base', $version->id, "{$version->tipo->etiqueta()} v{$version->version}"),
                    Cambios::entre(['version' => $version->version - 1], ['version' => $version->version]),
                    ['solicitud' => $solicitud->codigo],
                    $version->proyecto_id,
                );
            }
        });
    }

    public function rechazar(SolicitudCambio $solicitud, string $comentario): void
    {
        $this->tramitar($solicitud, $this->reglas->decidirCambio(...), fn (SolicitudCambio $solicitud) => $this->decidir($solicitud, EstadoSolicitudCambio::Rechazada, $comentario, []));
    }

    /** @param  list<LineaBase>  $versiones */
    private function decidir(SolicitudCambio $solicitud, EstadoSolicitudCambio $estado, string $comentario, array $versiones): void
    {
        $antes = $solicitud->only(['estado']);
        $solicitud->update([
            'estado' => $estado,
            'decision' => ['por' => EntregablesDeFase::actor(), 'en' => now()->utc()->toIso8601ZuluString(), 'comentario' => $comentario],
            'lineas_base_generadas' => array_map(fn (LineaBase $version) => $version->id, $versiones),
        ]);

        $aprobada = $estado === EstadoSolicitudCambio::Aprobada;
        $this->anotar(
            $solicitud,
            $aprobada ? 'control.cambio.aprobado' : 'control.cambio.rechazado',
            $aprobada ? 'Aprobación de una solicitud de cambio' : 'Rechazo de una solicitud de cambio',
            Cambios::entre($antes, $solicitud->only(['estado'])),
            ['comentario' => $comentario],
        );
    }

    /**
     * Relee la solicitud dentro de la transacción: si alguien la decidió mientras tanto, no se decide dos veces.
     *
     * @param  Closure(SolicitudCambio): (string|null)  $regla
     * @param  Closure(SolicitudCambio): void  $paso
     */
    private function tramitar(SolicitudCambio $solicitud, Closure $regla, Closure $paso): void
    {
        $this->reglas->cambiar($solicitud->proyecto_id, function (Proyecto $proyecto) use ($solicitud, $regla, $paso) {
            $actual = SolicitudCambio::query()->whereKey($solicitud->getKey())->firstOrFail();
            $this->reglas->exigir('cambio', $regla($actual));
            $paso($actual);
            $this->entregables->revisarCambios($proyecto);
        });
    }

    private function codigoSiguiente(Proyecto $proyecto): string
    {
        $ultimo = SolicitudCambio::query()->where('proyecto_id', $proyecto->id)->pluck('codigo')
            ->max(fn (string $codigo) => (int) preg_replace('/\D/', '', $codigo));

        return sprintf('SC-%02d', (int) $ultimo + 1);
    }

    /**
     * @param  list<Cambio>  $cambios
     * @param  array<string, mixed>  $datos
     */
    private function anotar(SolicitudCambio $solicitud, string $accion, string $descripcion, array $cambios, array $datos = []): void
    {
        $this->auditoria->registrar($accion, $descripcion, new ElementoAuditado('Solicitud de cambio', $solicitud->id, "{$solicitud->codigo} · {$solicitud->titulo}"), $cambios, $datos, $solicitud->proyecto_id);
    }
}
