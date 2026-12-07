<?php

namespace App\Services\Cmi;

use App\Models\IndicadorKpi;

/**
 * Salud de un proyecto: el peor semáforo entre CPI y SPI con los umbrales del catálogo de indicadores
 * (spec 005, FR-003 a FR-005; research D-01, D-02). Sin ninguno de los dos, verde "Sin mediciones todavía".
 */
class EvaluadorSalud
{
    public const SIN_MEDICIONES = 'Sin mediciones todavía';

    /** Umbrales por defecto [verde, amarillo] si el catálogo no tiene el indicador (D-05 de la 003). */
    private const POR_DEFECTO = [0.95, 0.85];

    /** @var array<string, array{float, float}>|null se leen una vez por instancia */
    private ?array $umbrales = null;

    public function evaluar(Desempeno $desempeno): Salud
    {
        $costo = $this->semaforo('cpi', $desempeno->cpi);
        $cronograma = $this->semaforo('spi', $desempeno->spi);
        $peor = Semaforo::peor($costo, $cronograma);

        return new Salud(
            semaforo: $peor ?? Semaforo::Verde,
            costo: $costo,
            cronograma: $cronograma,
            medida: $peor !== null,
            explicacion: $this->explicar($peor, $costo, $cronograma),
        );
    }

    private function semaforo(string $indicador, ?float $valor): ?Semaforo
    {
        return $valor === null ? null : Semaforo::segunUmbrales($valor, ...$this->umbralesDe($indicador));
    }

    /** @return array{float, float} */
    private function umbralesDe(string $indicador): array
    {
        $this->umbrales ??= IndicadorKpi::query()->whereIn('clave', ['cpi', 'spi'])->get()
            ->mapWithKeys(fn (IndicadorKpi $i) => [$i->clave => [$i->umbral_verde, $i->umbral_amarillo]])->all();

        return $this->umbrales[$indicador] ?? self::POR_DEFECTO;
    }

    private function explicar(?Semaforo $peor, ?Semaforo $costo, ?Semaforo $cronograma): string
    {
        $causa = match (true) {
            $costo === $cronograma => 'Costo y cronograma',
            $costo === $peor => 'Costo',
            default => 'Cronograma',
        };

        return match ($peor) {
            null => self::SIN_MEDICIONES,
            Semaforo::Verde => 'Dentro del plan',
            default => $causa.' '.$peor->situacion(),
        };
    }
}
