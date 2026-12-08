<?php

namespace App\Services\Cmi;

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Collection;

/**
 * CPI y SPI de un conjunto de proyectos (spec 005, FR-004; research D-03, D-13).
 *
 * Usa el servicio de valor ganado si hay una implementación registrada (la registra la spec 008). Mientras
 * no la haya, toma la última medición guardada de cada índice. Es el único punto que conoce el origen.
 */
class LectorDesempeno
{
    public function __construct(private readonly Container $contenedor) {}

    /**
     * @param  iterable<Proyecto>  $proyectos  los que la persona puede ver: quien llama ya los limitó
     * @return array<string, Desempeno> por id de proyecto, con todos los pedidos
     */
    public function de(iterable $proyectos): array
    {
        $lista = collect($proyectos)->values()->all();

        return match (true) {
            $lista === [] => [],
            $this->contenedor->bound(ServicioIndicadores::class) => $this->calculado($lista),
            default => $this->guardado($lista),
        };
    }

    /**
     * @param  list<Proyecto>  $proyectos
     * @return array<string, Desempeno>
     */
    private function calculado(array $proyectos): array
    {
        $hoy = Fechas::ahora()->startOfDay();
        // El contrato trata la fecha de corte como un día del calendario: medianoche UTC (D-09 de la 003).
        $kpis = $this->contenedor->make(ServicioIndicadores::class)
            ->kpisDePortafolio($proyectos, CarbonImmutable::parse($hoy->toDateString(), 'UTC'))->proyectos;

        $resultado = [];
        foreach ($proyectos as $proyecto) {
            $delProyecto = $kpis[$proyecto->id] ?? null;
            $resultado[$proyecto->id] = new Desempeno($delProyecto?->cpi, $delProyecto?->spi, $hoy, $delProyecto);
        }

        return $resultado;
    }

    /**
     * @param  list<Proyecto>  $proyectos
     * @return array<string, Desempeno>
     */
    private function guardado(array $proyectos): array
    {
        $ids = array_map(fn (Proyecto $p) => $p->id, $proyectos);

        $ultimas = [];
        foreach ($this->ultimasMediciones($ids) as $medicion) {
            $ultimas[$medicion['proyecto']][$medicion['indicador']] = $medicion;
        }

        $resultado = [];
        foreach ($ids as $id) {
            $cortes = array_column($ultimas[$id] ?? [], 'corte');
            $resultado[$id] = new Desempeno(
                $ultimas[$id]['cpi']['valor'] ?? null,
                $ultimas[$id]['spi']['valor'] ?? null,
                $cortes === [] ? null : CarbonImmutable::parse(max($cortes), Fechas::zona()),
            );
        }

        return $resultado;
    }

    /**
     * Una sola consulta para todos los proyectos (research D-14).
     *
     * @param  list<string>  $ids
     * @return list<array{proyecto: string, indicador: string, valor: float, corte: string}>
     */
    private function ultimasMediciones(array $ids): array
    {
        $filas = MedicionKpi::query()->toBase()->raw(fn (Collection $coleccion) => $coleccion->aggregate([
            ['$match' => ['proyecto_id' => ['$in' => $ids], 'indicador' => ['$in' => ['cpi', 'spi']]]],
            ['$sort' => ['proyecto_id' => 1, 'indicador' => 1, 'fecha_corte' => 1]],
            ['$group' => [
                '_id' => ['proyecto' => '$proyecto_id', 'indicador' => '$indicador'],
                'valor' => ['$last' => '$valor'],
                'corte' => ['$last' => '$fecha_corte'],
            ]],
        ], ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']])->toArray());

        return array_map(function (array $fila) {
            $corte = $fila['corte'];
            assert($corte instanceof UTCDateTime);

            return [
                'proyecto' => (string) $fila['_id']['proyecto'],
                'indicador' => (string) $fila['_id']['indicador'],
                'valor' => (float) $fila['valor'],
                'corte' => $corte->toDateTime()->format('Y-m-d'),
            ];
        }, $filas);
    }
}
