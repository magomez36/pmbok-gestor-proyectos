<?php

namespace App\Services\Control;

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\Enums\OrigenMedicion;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Support\Fechas;
use Carbon\CarbonImmutable;

/** Mediciones guardadas de los indicadores en una fecha de corte (spec 008, FR-003, FR-004; data-model.md). */
class MedicionesService
{
    /** Los registra una persona (spec 010): el cálculo solo los lee. */
    private const MANUALES = ['satisfaccion_sponsor'];

    /** Cortes que muestra el historial. */
    private const CORTES = 24;

    public function __construct(
        private readonly ServicioIndicadores $indicadores,
        private readonly ReglasControl $reglas,
        private readonly EntregablesControl $entregables,
        private readonly Auditoria $auditoria,
    ) {}

    /** Guarda los indicadores calculados; si ya había una medición de esa fecha, la sustituye. */
    public function guardar(Proyecto $proyecto, CarbonImmutable $corte): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) use ($corte) {
            $this->reglas->exigir('corte', $this->reglas->lineasBase($proyecto));
            $kpis = $this->indicadores->kpisDeProyecto($proyecto, $corte);

            foreach (array_diff_key($kpis->valores(), array_flip(self::MANUALES)) as $indicador => $valor) {
                $clave = ['proyecto_id' => $proyecto->id, 'indicador' => $indicador, 'fecha_corte' => $corte];

                $valor === null
                    ? MedicionKpi::query()->where($clave)->delete()
                    : MedicionKpi::query()->updateOrCreate($clave, [
                        'valor' => round($valor, 2), 'origen' => OrigenMedicion::Calculado, 'registrada_por' => EntregablesDeFase::actor(), 'nota' => null,
                    ]);
            }

            $vg = $kpis->valorGanado;
            $this->auditoria->registrar(
                'control.medicion.guardada',
                'Medición del valor ganado',
                new ElementoAuditado('Proyecto', $proyecto->id, $proyecto->descripcionCorta()),
                datos: ['fecha_corte' => $corte->toDateString(), 'bac' => $vg->bac, 'pv' => $vg->pv, 'ev' => $vg->ev, 'ac' => $vg->ac, 'cpi' => $vg->cpi, 'spi' => $vg->spi],
                proyectoId: $proyecto->id,
            );
            $this->entregables->medicionGuardada($proyecto, Fechas::formatear(DiaVisible::de($corte), 'fecha'));
        });
    }

    /**
     * CPI y SPI de los últimos cortes guardados, del más reciente al más antiguo.
     *
     * @return list<array{corte: CarbonImmutable, cpi: float|null, spi: float|null}>
     */
    public function historial(Proyecto $proyecto): array
    {
        return MedicionKpi::query()->where('proyecto_id', $proyecto->id)->whereIn('indicador', ['cpi', 'spi'])->orderByDesc('fecha_corte')->limit(2 * self::CORTES)->get()
            ->toBase()->groupBy(fn (MedicionKpi $medicion) => $medicion->fecha_corte->toDateString())
            ->map(fn ($delCorte, string $dia) => [
                'corte' => DiaVisible::de($dia),
                'cpi' => $delCorte->firstWhere('indicador', 'cpi')?->valor,
                'spi' => $delCorte->firstWhere('indicador', 'spi')?->valor,
            ])->take(self::CORTES)->values()->all();
    }
}
