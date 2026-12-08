<?php

namespace App\Services\Control\Indicadores;

use App\Contracts\Indicadores\KpisPortafolio;
use App\Contracts\Indicadores\KpisProyecto;
use App\Contracts\Indicadores\ServicioIndicadores;
use App\Contracts\Indicadores\ValorGanado;
use App\Models\Actividad;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;

/**
 * Valor ganado y KPIs de los proyectos (spec 008, FR-001 y FR-005; research D-05, D-06 y D-09).
 * Implementa el contrato de la 003 que usan los cuadros de mando (specs 005 y 010).
 */
class CalculadoraIndicadores implements ServicioIndicadores
{
    public function __construct(private readonly FuenteIndicadores $fuente) {}

    public function valorGanado(Proyecto $proyecto, CarbonImmutable $fechaCorte): ValorGanado
    {
        return $this->kpisDeProyecto($proyecto, $fechaCorte)->valorGanado;
    }

    public function kpisDeProyecto(Proyecto $proyecto, CarbonImmutable $fechaCorte): KpisProyecto
    {
        return $this->kpisDePortafolio([$proyecto], $fechaCorte)->proyectos[$proyecto->id];
    }

    public function kpisDePortafolio(iterable $proyectos, CarbonImmutable $fechaCorte): KpisPortafolio
    {
        $ids = collect($proyectos)->map(fn (Proyecto $proyecto) => $proyecto->id)->unique()->values()->all();

        $kpis = [];
        foreach ($this->fuente->cargar($ids, $fechaCorte) as $id => $datos) {
            $kpis[$id] = $this->kpis($id, $datos, $fechaCorte);
        }

        $suma = fn (string $medida) => array_sum(array_map(fn (KpisProyecto $k) => $k->valorGanado->{$medida}, $kpis));
        [$bac, $pv, $ev, $ac] = [$suma('bac'), $suma('pv'), $suma('ev'), $suma('ac')];

        return new KpisPortafolio(
            fechaCorte: $fechaCorte,
            presupuestoTotal: $bac,
            ejecutadoTotal: $ac,
            valorGanadoTotal: $ev,
            cpi: self::dividir($ev, $ac),
            spi: self::dividir($ev, $pv),
            proyectos: $kpis,
        );
    }

    private function kpis(string $proyectoId, DatosIndicadores $datos, CarbonImmutable $fechaCorte): KpisProyecto
    {
        $vg = $this->medir($datos, $fechaCorte);
        $corte = $fechaCorte->toDateString();
        $vencidos = $datos->actividades->filter(fn (Actividad $a) => $a->es_hito && $a->fin_planificado->toDateString() <= $corte);
        $enPlazo = $vencidos->filter(fn (Actividad $a) => $a->hito_cumplido_en !== null && $a->hito_cumplido_en->lte($a->fin_planificado));
        $bajas = $datos->miembros->filter(fn (MiembroEquipo $m) => $m->fecha_baja !== null && $m->fecha_baja->toDateString() <= $corte);

        return new KpisProyecto(
            proyectoId: $proyectoId,
            valorGanado: $vg,
            cpi: $vg->cpi,
            desviacionPresupuesto: $vg->bac > 0 ? self::porcentaje($vg->ac - $vg->ev, $vg->ev) : null,
            eacFrenteBac: $vg->eac === null ? null : round($vg->eac / $vg->bac, 4),
            entregablesAceptados: self::porcentaje(
                $datos->presentados->filter(fn (EntregableProducto $e) => $e->estado === EstadoEntregableProducto::Aceptado)->count(),
                $datos->presentados->count(),
            ),
            satisfaccionSponsor: $datos->satisfaccion,
            incidentesClienteAbiertos: $datos->incidentesCliente,
            spi: $vg->spi,
            hitosCumplidos: self::porcentaje($enPlazo->count(), $vencidos->count()),
            cambiosAprobados: $datos->cambios->where('estado', EstadoSolicitudCambio::Aprobada)->count(),
            cambiosRechazados: $datos->cambios->where('estado', EstadoSolicitudCambio::Rechazada)->count(),
            riesgosAltosAbiertos: $datos->riesgosAltos,
            leccionesRegistradas: $datos->lecciones,
            horasCapacitacion: self::horasPorMiembro($datos, $datos->miembros->count() - $bajas->count(), $corte),
            rotacionEquipo: self::porcentaje($bajas->count(), $datos->miembros->count()),
        );
    }

    private function medir(DatosIndicadores $datos, CarbonImmutable $fechaCorte): ValorGanado
    {
        $vivas = $datos->actividades->keyBy('id');

        $planificadas = array_map(fn (array $foto) => [
            'inicio' => (string) $foto['inicio'],
            'fin' => (string) $foto['fin'],
            'valor' => (int) $foto['valor_planificado_centavos'],
            'avance' => $vivas->get($foto['id'])->porcentaje_avance ?? 0,
            'inicio_real' => $vivas->get($foto['id'])?->inicio_real?->toDateString(),
        ], array_values($datos->cronograma->contenido['actividades'] ?? []));

        $bac = $datos->costo === null ? null : (int) $datos->costo->contenido['total_centavos'];

        return CalculoValorGanado::calcular($fechaCorte, $bac, $planificadas, $datos->costoReal);
    }

    /** Horas de los miembros activos hasta el corte, entre los miembros activos: las de quien se fue no cuentan. */
    private static function horasPorMiembro(DatosIndicadores $datos, int $activos, string $corte): ?float
    {
        $horas = $datos->miembros
            ->filter(fn (MiembroEquipo $m) => $m->fecha_baja === null || $m->fecha_baja->toDateString() > $corte)
            ->flatMap(fn (MiembroEquipo $m) => $m->capacitaciones)
            ->filter(fn (array $capacitacion) => $capacitacion['fecha'] <= $corte)
            ->sum('horas');

        return $activos > 0 ? round($horas / $activos, 2) : null;
    }

    private static function porcentaje(int $parte, int $total): ?float
    {
        return $total > 0 ? round($parte / $total * 100, 2) : null;
    }

    private static function dividir(int $dividendo, int $divisor): ?float
    {
        return $divisor > 0 ? (float) ($dividendo / $divisor) : null;
    }
}
