<?php

namespace App\Services\Inicio;

use App\Models\ActaConstitucion;
use App\Models\Enums\EstadoActa;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Acta de constitución del proyecto (spec 004, historias 1 y 2; FR-001 a FR-007, FR-017).
 *
 * Cada acción es una transacción de MongoDB con su entrada en la bitácora y, cuando corresponde, el cambio
 * del entregable de Inicio `inicio.acta_constitucion` (research D-08). La aprobación y su retirada son
 * actualizaciones condicionales: con dos pestañas solo cuenta la primera (D-09).
 */
class ActaConstitucionService
{
    public const CLAVE_ENTREGABLE = 'inicio.acta_constitucion';

    public const MENSAJE_YA_EXISTE = 'Este proyecto ya tiene un acta de constitución.';

    public const MENSAJE_APROBADA_NO_EDITABLE = 'El acta está aprobada: retira antes la aprobación para corregirla.';

    public const MENSAJE_YA_APROBADA = 'El acta ya está aprobada.';

    public const MENSAJE_NO_APROBADA = 'El acta no está aprobada.';

    public const MOTIVO_RETIRADA = 'Se retiró la aprobación del acta para corregirla.';

    /** Campos del acta que se registran en la bitácora al crearla. */
    private const CAMPOS = ['objetivo', 'justificacion', 'alcance_alto_nivel', 'presupuesto_preliminar_centavos', 'fecha_inicio_preliminar', 'fecha_fin_preliminar', 'patrocinador', 'supuestos', 'restricciones', 'estado'];

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly EntregablesDeFase $entregables,
        private readonly ReglasInicio $reglas,
    ) {}

    /**
     * @param  array{objetivo: string, justificacion: string, alcance_alto_nivel: string, presupuesto_preliminar_centavos: int, fecha_inicio_preliminar: string, fecha_fin_preliminar: string, patrocinador: array{nombre: string, cargo: string, correo: string|null}, supuestos: list<string>, restricciones: list<string>}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): ActaConstitucion
    {
        $this->comprobarReglas($proyecto);

        if (ActaConstitucion::query()->where('proyecto_id', $proyecto->id)->exists()) {
            throw ValidationException::withMessages(['acta' => self::MENSAJE_YA_EXISTE]);
        }

        try {
            return $this->transaccion(function () use ($proyecto, $datos) {
                $acta = ActaConstitucion::query()->forceCreate([
                    ...$this->atributos($datos),
                    'proyecto_id' => $proyecto->id,
                    'estado' => EstadoActa::Borrador,
                    'aprobacion' => null,
                ]);

                $this->auditoria->registrar(
                    'inicio.acta.creada',
                    'Creación del acta de constitución',
                    self::elemento($acta, $proyecto),
                    Cambios::entre([], $acta->only(self::CAMPOS), self::CAMPOS),
                    proyectoId: $proyecto->id,
                );

                return $acta;
            });
        } catch (BulkWriteException) {
            // Índice único actas_proyecto_unique: otra petición la creó a la vez (D-09).
            throw ValidationException::withMessages(['acta' => self::MENSAJE_YA_EXISTE]);
        }
    }

    /**
     * @param  array{objetivo: string, justificacion: string, alcance_alto_nivel: string, presupuesto_preliminar_centavos: int, fecha_inicio_preliminar: string, fecha_fin_preliminar: string, patrocinador: array{nombre: string, cargo: string, correo: string|null}, supuestos: list<string>, restricciones: list<string>}  $datos
     */
    public function actualizar(ActaConstitucion $acta, array $datos): ActaConstitucion
    {
        $proyecto = $this->proyecto($acta);
        $this->comprobarReglas($proyecto);

        if ($acta->estado !== EstadoActa::Borrador) {
            throw ValidationException::withMessages(['acta' => self::MENSAJE_APROBADA_NO_EDITABLE]);
        }

        return $this->transaccion(function () use ($acta, $datos, $proyecto) {
            $acta->fill($this->atributos($datos))->save();
            $cambios = Cambios::delModelo($acta);

            if ($cambios !== []) {
                $this->auditoria->registrar('inicio.acta.editada', 'Edición del acta de constitución', self::elemento($acta, $proyecto), $cambios, proyectoId: $proyecto->id);
            }

            return $acta;
        });
    }

    /**
     * Registra la aprobación del sponsor del acta (D-01): quien aprueba y su rol son el nombre y el cargo del
     * sponsor; la fecha (AAAA-MM-DD) se guarda a las 12:00 UTC (D-11).
     */
    public function aprobar(ActaConstitucion $acta, string $fecha, string $comentario): ActaConstitucion
    {
        $proyecto = $this->proyecto($acta);
        $this->comprobarReglas($proyecto);

        return $this->transaccion(function () use ($acta, $fecha, $comentario, $proyecto) {
            $sponsor = $acta->patrocinador;
            $usuario = EntregablesDeFase::actor();
            $aprobacion = [
                'aprobada_por' => $sponsor['nombre'],
                'aprobada_en' => FechasInicio::mediodiaUtc($fecha),
                'comentario' => $comentario,
                'registrada_por' => $usuario,
            ];

            $this->actualizarSiEsta($acta, EstadoActa::Borrador, ['estado' => EstadoActa::Aprobada->value, 'aprobacion' => $aprobacion], self::MENSAJE_YA_APROBADA);

            $this->auditoria->registrar(
                'inicio.acta.aprobada',
                'Aprobación del acta de constitución por el sponsor',
                self::elemento($acta, $proyecto),
                [new Cambio('estado', EstadoActa::Borrador->value, EstadoActa::Aprobada->value)],
                ['aprobada_por' => $sponsor['nombre'], 'rol' => $sponsor['cargo'], 'fecha' => $fecha, 'comentario' => $comentario],
                $proyecto->id,
            );

            $descripcion = "Aprobada por {$sponsor['nombre']} ({$sponsor['cargo']})";
            $this->entregables->completar(
                $proyecto,
                self::CLAVE_ENTREGABLE,
                "Acta aprobada por {$sponsor['nombre']} ({$sponsor['cargo']}).",
                new ReferenciaEntregable('Acta de constitución', $acta->id, $descripcion),
            );

            return $acta->refresh();
        });
    }

    /** Devuelve un acta aprobada a borrador para corregirla y reabre su entregable (D-02). */
    public function retirarAprobacion(ActaConstitucion $acta): ActaConstitucion
    {
        $proyecto = $this->proyecto($acta);
        $this->comprobarReglas($proyecto);

        return $this->transaccion(function () use ($acta, $proyecto) {
            $anterior = $acta->aprobacion;

            $this->actualizarSiEsta($acta, EstadoActa::Aprobada, ['estado' => EstadoActa::Borrador->value, 'aprobacion' => null], self::MENSAJE_NO_APROBADA);

            $this->auditoria->registrar(
                'inicio.acta.aprobacion_retirada',
                'Retirada de la aprobación del acta de constitución',
                self::elemento($acta, $proyecto),
                [new Cambio('estado', EstadoActa::Aprobada->value, EstadoActa::Borrador->value)],
                ['aprobacion_retirada' => $anterior],
                $proyecto->id,
            );

            $this->entregables->reabrir($proyecto, self::CLAVE_ENTREGABLE, self::MOTIVO_RETIRADA);

            return $acta->refresh();
        });
    }

    public static function elemento(ActaConstitucion $acta, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Acta de constitución', $acta->id, "Acta de {$proyecto->codigo}");
    }

    /**
     * @param  array{objetivo: string, justificacion: string, alcance_alto_nivel: string, presupuesto_preliminar_centavos: int, fecha_inicio_preliminar: string, fecha_fin_preliminar: string, patrocinador: array{nombre: string, cargo: string, correo: string|null}, supuestos: list<string>, restricciones: list<string>}  $datos
     * @return array<string, mixed>
     */
    private function atributos(array $datos): array
    {
        return [
            'objetivo' => $datos['objetivo'],
            'justificacion' => $datos['justificacion'],
            'alcance_alto_nivel' => $datos['alcance_alto_nivel'],
            'presupuesto_preliminar_centavos' => $datos['presupuesto_preliminar_centavos'],
            // Días del calendario a medianoche UTC, como manda el contrato de la 003 (D-11).
            'fecha_inicio_preliminar' => FechasInicio::diaDelCalendario($datos['fecha_inicio_preliminar']),
            'fecha_fin_preliminar' => FechasInicio::diaDelCalendario($datos['fecha_fin_preliminar']),
            'patrocinador' => $datos['patrocinador'],
            'supuestos' => $datos['supuestos'],
            'restricciones' => $datos['restricciones'],
        ];
    }

    /**
     * Actualización condicional atómica: solo se aplica si el acta sigue en el estado esperado (D-09).
     *
     * @param  array<string, mixed>  $cambios
     */
    private function actualizarSiEsta(ActaConstitucion $acta, EstadoActa $esperado, array $cambios, string $mensaje): void
    {
        $modificadas = ActaConstitucion::query()
            ->where('_id', $acta->getKey())
            ->where('estado', $esperado->value)
            ->update($cambios);

        if ($modificadas === 0) {
            throw ValidationException::withMessages(['acta' => $mensaje]);
        }
    }

    private function comprobarReglas(Proyecto $proyecto): void
    {
        $impedimento = $this->reglas->impedimentoParaActa($proyecto);

        if ($impedimento !== null) {
            throw ValidationException::withMessages(['acta' => $impedimento]);
        }
    }

    /** El proyecto leído de nuevo: la fase y el estado pueden haber cambiado desde que se cargó el acta. */
    private function proyecto(ActaConstitucion $acta): Proyecto
    {
        return Proyecto::query()->findOrFail($acta->proyecto_id);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operacion
     * @return T
     */
    private function transaccion(Closure $operacion): mixed
    {
        return DB::connection('mongodb')->transaction($operacion);
    }
}
