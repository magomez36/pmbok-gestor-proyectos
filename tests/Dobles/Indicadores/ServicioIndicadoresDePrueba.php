<?php

namespace Tests\Dobles\Indicadores;

use App\Contracts\Indicadores\KpisPortafolio;
use App\Contracts\Indicadores\KpisProyecto;
use App\Contracts\Indicadores\ServicioIndicadores;
use App\Contracts\Indicadores\ValorGanado;
use App\Models\Proyecto;
use Carbon\CarbonImmutable;

/**
 * Doble del servicio de indicadores para las specs 005 y 010 (spec 003, contracts/indicadores.md;
 * research D-17). Por defecto devuelve CasosConocidos::enPlan() para cualquier proyecto; `fijar()`
 * cambia el resultado de un proyecto y `llamadas()` permite comprobar que se usó.
 *
 *     $doble = new ServicioIndicadoresDePrueba;
 *     $doble->fijar($proyecto, CasosConocidos::sobrecosto($proyecto->id));
 *     $this->app->instance(ServicioIndicadores::class, $doble);
 */
final class ServicioIndicadoresDePrueba implements ServicioIndicadores
{
    /** @var array<string, KpisProyecto> */
    private array $fijados = [];

    /** @var list<array{metodo: string, proyectoId: string|null, fechaCorte: string}> */
    private array $llamadas = [];

    public function fijar(Proyecto $proyecto, KpisProyecto $kpis): self
    {
        $this->fijados[(string) $proyecto->id] = $kpis;

        return $this;
    }

    /** @return list<array{metodo: string, proyectoId: string|null, fechaCorte: string}> */
    public function llamadas(): array
    {
        return $this->llamadas;
    }

    public function valorGanado(Proyecto $proyecto, CarbonImmutable $fechaCorte): ValorGanado
    {
        $this->anotar('valorGanado', $proyecto, $fechaCorte);

        return $this->resultado($proyecto, $fechaCorte)->valorGanado;
    }

    public function kpisDeProyecto(Proyecto $proyecto, CarbonImmutable $fechaCorte): KpisProyecto
    {
        $this->anotar('kpisDeProyecto', $proyecto, $fechaCorte);

        return $this->resultado($proyecto, $fechaCorte);
    }

    public function kpisDePortafolio(iterable $proyectos, CarbonImmutable $fechaCorte): KpisPortafolio
    {
        $this->anotar('kpisDePortafolio', null, $fechaCorte);

        $porProyecto = [];
        foreach ($proyectos as $proyecto) {
            $porProyecto[(string) $proyecto->id] = $this->resultado($proyecto, $fechaCorte);
        }

        $suma = fn (string $campo) => array_sum(array_map(fn (KpisProyecto $k) => $k->valorGanado->{$campo}, $porProyecto));
        [$bac, $pv, $ev, $ac] = [$suma('bac'), $suma('pv'), $suma('ev'), $suma('ac')];

        return new KpisPortafolio(
            fechaCorte: $fechaCorte,
            presupuestoTotal: $bac,
            ejecutadoTotal: $ac,
            valorGanadoTotal: $ev,
            cpi: $ac > 0 ? $ev / $ac : null,
            spi: $pv > 0 ? $ev / $pv : null,
            proyectos: $porProyecto,
        );
    }

    private function resultado(Proyecto $proyecto, CarbonImmutable $fechaCorte): KpisProyecto
    {
        $kpis = $this->fijados[(string) $proyecto->id] ?? CasosConocidos::enPlan((string) $proyecto->id, $fechaCorte);

        // La fecha de corte es siempre la pedida, aunque el resultado se fijara con otra.
        if ($kpis->valorGanado->fechaCorte->toDateString() === $fechaCorte->toDateString()) {
            return $kpis;
        }

        $vg = $kpis->valorGanado;

        return new KpisProyecto(...[
            ...get_object_vars($kpis),
            'valorGanado' => new ValorGanado(...[...get_object_vars($vg), 'fechaCorte' => $fechaCorte]),
        ]);
    }

    private function anotar(string $metodo, ?Proyecto $proyecto, CarbonImmutable $fechaCorte): void
    {
        $this->llamadas[] = ['metodo' => $metodo, 'proyectoId' => $proyecto === null ? null : (string) $proyecto->id, 'fechaCorte' => $fechaCorte->toDateString()];
    }
}
