<?php

namespace App\Services\Control;

use App\Models\Actividad;
use App\Models\Catalogo;
use App\Models\ElementoAlcance;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\PartidaPresupuesto;
use App\Models\SolicitudCambio;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Aplica una solicitud aprobada (spec 008, FR-009, FR-010; research D-03, D-04): crea la versión nueva de cada línea base
 * a partir de la vigente y hace el mismo cambio en la planificación. Participa en la transacción de quien llama.
 */
class AplicacionCambio
{
    public const MENSAJE_ACTIVIDADES = 'Elige al menos una actividad sin terminar del proyecto.';

    public const MENSAJE_ACTIVIDAD_COSTO = 'Elige la actividad sin terminar que recibe el costo.';

    /**
     * @param  array{elemento_id: string|null, elemento_nombre: string|null, actividades: list<string>, actividad_costo_id: string|null, categoria: string|null}  $datos
     * @return list<LineaBase> las versiones creadas
     */
    public function aplicar(SolicitudCambio $solicitud, array $datos): array
    {
        $vigentes = LineaBase::query()->where('proyecto_id', $solicitud->proyecto_id)->where('vigente', true)->get()
            ->keyBy(fn (LineaBase $linea) => $linea->tipo->value);
        $contenidos = $vigentes->map(fn (LineaBase $linea) => $linea->contenido)->all();

        foreach (self::lineasQueCambian($solicitud) as $tipo) {
            if (! isset($contenidos[$tipo->value])) {
                throw self::error('cambio', 'El proyecto no tiene una línea base vigente de '.mb_strtolower($tipo->etiqueta()).'.');
            }
        }

        $afecta = fn (TipoLineaBase $tipo) => in_array($tipo, $solicitud->lineas_afectadas, true);
        if ($afecta(TipoLineaBase::Alcance)) {
            $contenidos['alcance'] = $this->alcance($solicitud, $contenidos['alcance'], $datos['elemento_id'], $datos['elemento_nombre']);
        }
        if ($afecta(TipoLineaBase::Cronograma)) {
            $contenidos['cronograma'] = $this->plazo($solicitud, $contenidos['cronograma'], $datos['actividades']);
        }
        if ($afecta(TipoLineaBase::Costo)) {
            [$contenidos['costo'], $contenidos['cronograma']] = $this->costo($solicitud, $contenidos['costo'], $contenidos['cronograma'], $datos['actividad_costo_id'], $datos['categoria']);
        }

        return array_map(
            fn (TipoLineaBase $tipo) => $this->versionar($solicitud, $vigentes->get($tipo->value) ?? throw self::error('cambio', ReglasControl::MENSAJE_SIN_LINEAS_BASE), $contenidos[$tipo->value]),
            self::lineasQueCambian($solicitud),
        );
    }

    /**
     * Las afectadas y, si cambia el costo, también el cronograma, que reparte el valor planificado (D-04).
     *
     * @return list<TipoLineaBase>
     */
    public static function lineasQueCambian(SolicitudCambio $solicitud): array
    {
        $afectadas = $solicitud->lineas_afectadas;
        $conCosto = in_array(TipoLineaBase::Costo, $afectadas, true);

        return array_values(array_filter(
            TipoLineaBase::cases(),
            fn (TipoLineaBase $tipo) => in_array($tipo, $afectadas, true) || ($conCosto && $tipo === TipoLineaBase::Cronograma),
        ));
    }

    /**
     * Actividades que un cambio todavía puede mover o a las que puede asignar costo.
     *
     * @return Collection<int, Actividad>
     */
    public function sinTerminar(string $proyectoId): Collection
    {
        return Actividad::query()->where('proyecto_id', $proyectoId)->where('porcentaje_avance', '<', 100)->whereNull('fin_real')->whereNull('hito_cumplido_en')
            ->orderBy('orden')->get()->toBase();
    }

    /**
     * @param  array<string, mixed>  $contenido
     * @return array<string, mixed>
     */
    private function alcance(SolicitudCambio $solicitud, array $contenido, ?string $elementoId, ?string $nombre): array
    {
        if ($nombre === null || $nombre === '') {
            throw self::error('elemento_nombre', 'Escribe el nombre del elemento del alcance.');
        }

        if ($elementoId === null) {
            $elemento = $this->elementoNuevo($solicitud, $nombre);
            $contenido['elementos'][] = ['id' => $elemento->id, 'codigo' => $elemento->codigo, 'nombre' => $nombre, 'tipo' => $elemento->tipo->value];

            return $contenido;
        }

        $posicion = array_search($elementoId, array_column($contenido['elementos'], 'id'), true);
        $elemento = ElementoAlcance::query()->where('proyecto_id', $solicitud->proyecto_id)->find($elementoId);
        if ($posicion === false || $elemento === null) {
            throw self::error('elemento_id', 'Elige un elemento de la línea base del alcance.');
        }

        $elemento->update(['nombre' => $nombre]);
        $contenido['elementos'][$posicion]['nombre'] = $nombre;

        return $contenido;
    }

    private function elementoNuevo(SolicitudCambio $solicitud, string $nombre): ElementoAlcance
    {
        $raices = ElementoAlcance::query()->where('proyecto_id', $solicitud->proyecto_id)->whereNull('padre_id')->orderBy('orden')->get();
        $codigos = $raices->pluck('codigo');
        // En una EDT sigue la numeración (1, 2, 3…); en un backlog usa el código de la solicitud.
        $numerados = $codigos->every(fn (string $codigo) => ctype_digit($codigo));

        return ElementoAlcance::query()->create([
            'proyecto_id' => $solicitud->proyecto_id,
            'tipo' => $raices->first()->tipo ?? TipoElementoAlcance::Entregable,
            'codigo' => $numerados ? (string) ((int) $codigos->max() + 1) : $solicitud->codigo,
            'nombre' => $nombre,
            'descripcion' => $solicitud->impacto['alcance'],
            'padre_id' => null,
            'nivel' => 1,
            'orden' => (int) $raices->max('orden') + 1,
            'estimacion_puntos' => null,
            'criterios_aceptacion' => [],
        ]);
    }

    /**
     * @param  array<string, mixed>  $contenido
     * @param  list<string>  $elegidas
     * @return array<string, mixed>
     */
    private function plazo(SolicitudCambio $solicitud, array $contenido, array $elegidas): array
    {
        $dias = $solicitud->impacto['cronograma_dias'];
        $disponibles = $this->sinTerminar($solicitud->proyecto_id)->keyBy('id');
        $posiciones = array_flip(array_column($contenido['actividades'], 'id'));

        if ($elegidas === [] || array_diff($elegidas, $disponibles->keys()->all()) !== [] || array_diff($elegidas, array_keys($posiciones)) !== []) {
            throw self::error('actividades', self::MENSAJE_ACTIVIDADES);
        }

        foreach ($disponibles->only($elegidas) as $id => $actividad) {
            $foto = $contenido['actividades'][$posiciones[$id]];
            $empezada = $actividad->inicio_real !== null || $actividad->porcentaje_avance > 0;
            $inicio = CarbonImmutable::parse($foto['inicio'], 'UTC')->addDays($empezada ? 0 : $dias);
            $fin = CarbonImmutable::parse($foto['fin'], 'UTC')->addDays($dias);

            if ($fin->lt($inicio)) {
                throw self::error('actividades', "«{$actividad->nombre}» terminaría antes de empezar: quítala o revisa los días del análisis.");
            }

            $actividad->update(['inicio_planificado' => $inicio, 'fin_planificado' => $fin]);
            $contenido['actividades'][$posiciones[$id]] = [...$foto, 'inicio' => $inicio->toDateString(), 'fin' => $fin->toDateString()];
        }

        return $contenido;
    }

    /**
     * @param  array<string, mixed>  $costo
     * @param  array<string, mixed>  $cronograma
     * @return array{array<string, mixed>, array<string, mixed>}
     */
    private function costo(SolicitudCambio $solicitud, array $costo, array $cronograma, ?string $actividadId, ?string $categoria): array
    {
        $importe = $solicitud->impacto['costo_centavos'];
        $actividad = $this->sinTerminar($solicitud->proyecto_id)->first(fn (Actividad $a) => $a->id === $actividadId && ! $a->es_hito);
        $posicion = array_search($actividadId, array_column($cronograma['actividades'], 'id'), true);

        if ($actividad === null || $posicion === false) {
            throw self::error('actividad_costo_id', self::MENSAJE_ACTIVIDAD_COSTO);
        }
        if (! in_array($categoria, Catalogo::claves(Catalogo::CATEGORIAS_PRESUPUESTO), true)) {
            throw self::error('categoria', 'Elige una categoría del presupuesto.');
        }

        $valor = $cronograma['actividades'][$posicion]['valor_planificado_centavos'] + $importe;
        if ($valor < 0) {
            throw self::error('actividad_costo_id', "La reducción es mayor que el valor planificado de «{$actividad->nombre}»: elige otra actividad.");
        }

        $partida = PartidaPresupuesto::query()->create([
            'proyecto_id' => $solicitud->proyecto_id,
            'categoria' => $categoria,
            'descripcion' => "{$solicitud->codigo} · {$solicitud->titulo}",
            'monto_centavos' => $importe,
            'actividad_id' => $actividad->id,
            'es_reserva' => false,
        ]);
        $actividad->update(['valor_planificado_centavos' => $valor]);

        $cronograma['actividades'][$posicion]['valor_planificado_centavos'] = $valor;
        $costo['partidas'][] = ['id' => $partida->id, ...$partida->only(['categoria', 'descripcion', 'monto_centavos', 'es_reserva'])];
        $costo['total_centavos'] += $importe;

        return [$costo, $cronograma];
    }

    /** @param  array<string, mixed>  $contenido */
    private function versionar(SolicitudCambio $solicitud, LineaBase $vigente, array $contenido): LineaBase
    {
        $vigente->update(['vigente' => false]);

        return LineaBase::query()->create([
            'proyecto_id' => $solicitud->proyecto_id,
            'tipo' => $vigente->tipo,
            'version' => $vigente->version + 1,
            'vigente' => true,
            'aprobada_en' => now(),
            'aprobada_por' => EntregablesDeFase::actor(),
            'solicitud_cambio_id' => $solicitud->id,
            'motivo' => "{$solicitud->codigo} · {$solicitud->titulo}",
            'contenido' => $contenido,
        ]);
    }

    private static function error(string $campo, string $mensaje): ValidationException
    {
        return ValidationException::withMessages([$campo => $mensaje]);
    }
}
