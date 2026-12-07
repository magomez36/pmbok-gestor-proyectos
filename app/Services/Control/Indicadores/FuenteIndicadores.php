<?php

namespace App\Services\Control\Indicadores;

use App\Models\Actividad;
use App\Models\CostoReal;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\TipoLineaBase;
use App\Models\Incidente;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\MiembroEquipo;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\SolicitudCambio;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Lee lo que necesitan los indicadores de un conjunto de proyectos con un número fijo de consultas
 * (spec 008, FR-005; research D-09).
 */
class FuenteIndicadores
{
    /** Severidad desde la que un riesgo es alto (contracts/indicadores.md de la 003). */
    public const SEVERIDAD_ALTA = 15;

    /**
     * @param  list<string>  $ids
     * @return array<string, DatosIndicadores> por id de proyecto
     */
    public function cargar(array $ids, CarbonImmutable $fechaCorte): array
    {
        if ($ids === []) {
            return [];
        }

        // Los días se guardan a medianoche UTC; los momentos se comparan con el final del día de la persona.
        $dia = CarbonImmutable::parse($fechaCorte->toDateString(), 'UTC');
        $finDelDia = CarbonImmutable::parse($fechaCorte->toDateString(), Fechas::zona())->endOfDay()->utc();

        $lineas = $this->porProyecto(LineaBase::query()->where('vigente', true)->whereIn('tipo', [TipoLineaBase::Costo->value, TipoLineaBase::Cronograma->value]), $ids);
        $actividades = $this->porProyecto(Actividad::query(), $ids);
        $horas = $this->porProyecto(RegistroHoras::query()->where('fecha', '<=', $dia)->select(['proyecto_id', 'costo_centavos']), $ids);
        $costos = $this->porProyecto(CostoReal::query()->where('fecha', '<=', $dia)->select(['proyecto_id', 'monto_centavos']), $ids);
        $entregables = $this->porProyecto(EntregableProducto::query(), $ids);
        $satisfaccion = $this->porProyecto(MedicionKpi::query()->where('indicador', 'satisfaccion_sponsor')->where('fecha_corte', '<=', $dia)->orderBy('fecha_corte'), $ids);
        $incidentes = $this->porProyecto(Incidente::query()->where('reportado_por_cliente', true)->where('reportado_en', '<=', $finDelDia), $ids);
        $cambios = $this->porProyecto(SolicitudCambio::query()->whereIn('estado', [EstadoSolicitudCambio::Aprobada->value, EstadoSolicitudCambio::Rechazada->value]), $ids);
        $riesgos = $this->porProyecto(Riesgo::query()->where('severidad', '>=', self::SEVERIDAD_ALTA)->where('estado', '!=', EstadoRiesgo::Cerrado->value), $ids);
        $lecciones = $this->porProyecto(LeccionAprendida::query()->where('registrada_en', '<=', $finDelDia), $ids);
        $miembros = $this->porProyecto(MiembroEquipo::query()->where('fecha_alta', '<=', $dia), $ids);

        $datos = [];
        foreach ($ids as $id) {
            $delProyecto = $lineas->get($id, collect());
            $datos[$id] = new DatosIndicadores(
                costo: $delProyecto->firstWhere('tipo', TipoLineaBase::Costo),
                cronograma: $delProyecto->firstWhere('tipo', TipoLineaBase::Cronograma),
                actividades: $actividades->get($id, collect()),
                costoReal: (int) $horas->get($id, collect())->sum('costo_centavos') + (int) $costos->get($id, collect())->sum('monto_centavos'),
                presentados: $entregables->get($id, collect())->filter(fn (EntregableProducto $e) => $e->presentaciones !== [])->values(),
                satisfaccion: $satisfaccion->get($id, collect())->last()?->valor,
                incidentesCliente: $incidentes->get($id, collect())->filter(fn (Incidente $i) => $i->resuelto_en === null || $i->resuelto_en->gt($finDelDia))->count(),
                cambios: $cambios->get($id, collect())->filter(fn (SolicitudCambio $c) => CarbonImmutable::parse($c->decision['en'] ?? 'now')->lte($finDelDia))->values(),
                riesgosAltos: $riesgos->get($id, collect())->count(),
                lecciones: $lecciones->get($id, collect())->count(),
                miembros: $miembros->get($id, collect()),
            );
        }

        return $datos;
    }

    /**
     * @template TModelo of Model
     *
     * @param  Builder<TModelo>  $consulta
     * @param  list<string>  $ids
     * @return Collection<string, Collection<int, TModelo>>
     */
    private function porProyecto(Builder $consulta, array $ids): Collection
    {
        /** @var Collection<string, Collection<int, TModelo>> */
        return $consulta->whereIn('proyecto_id', $ids)->get()->toBase()->groupBy('proyecto_id');
    }
}
