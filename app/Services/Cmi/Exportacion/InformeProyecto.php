<?php

namespace App\Services\Cmi\Exportacion;

use App\Models\Enums\PerspectivaCmi;
use App\Models\Proyecto;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\FichaCmi;
use App\Services\Cmi\IndicadorEvaluado;
use App\Services\Cmi\PerspectivasProyecto;
use App\Services\Control\DiaVisible;
use App\Services\Portafolio\Fases\MotorFases;
use App\Support\Fechas;
use Illuminate\Support\Str;

/** El cuadro de un proyecto como informe, con los mismos servicios que su pantalla (spec 010, FR-009). */
class InformeProyecto
{
    public function __construct(
        private readonly CuadroDeMando $cuadro,
        private readonly PerspectivasProyecto $perspectivas,
        private readonly MotorFases $motor,
    ) {}

    public function de(Proyecto $proyecto): Informe
    {
        $ficha = $this->cuadro->deProyecto($proyecto);
        $perspectivas = $this->perspectivas->de($proyecto, $ficha->desempeno);

        return new Informe(
            'Cuadro de mando: '.$proyecto->descripcionCorta(),
            Str::slug('cuadro-de-mando-'.$proyecto->codigo).'-'.Fechas::ahora()->toDateString(),
            [$this->resumen($ficha), $this->indicadores($perspectivas), $this->mediciones($perspectivas), $this->entregables($proyecto)],
        );
    }

    private function resumen(FichaCmi $ficha): TablaInforme
    {
        $proyecto = $ficha->proyecto;

        return new TablaInforme('Resumen', ['Dato', 'Valor'], [
            ['Código', $proyecto->codigo],
            ['Nombre', $proyecto->nombre],
            ['Gerente', $proyecto->gerente->name ?? 'Sin gerente'],
            ['Datos al', Fechas::formatear($ficha->desempeno->fechaCorte, 'fecha', 'Sin datos')],
            ['Fase actual', $proyecto->fase->etiqueta()],
            ['Estado', $proyecto->estado->etiqueta()],
            $ficha->dias === null ? ['Cerrado el', Fechas::formatear($proyecto->cerrado_en, 'fecha')] : ['Días en la fase', Cifra::cantidad($ficha->dias)],
            ['Salud', $ficha->salud->semaforo->etiqueta().': '.$ficha->salud->explicacion],
            ['Alertas', implode(' · ', $ficha->alertas) ?: 'Ninguna'],
        ]);
    }

    /** @param  array<string, list<IndicadorEvaluado>>  $perspectivas */
    private function indicadores(array $perspectivas): TablaInforme
    {
        return new TablaInforme('Indicadores', ['Perspectiva', 'Indicador', 'Valor', 'Meta', 'Semáforo', 'Tendencia'], self::porIndicador($perspectivas, fn (string $perspectiva, IndicadorEvaluado $i) => [[
            $perspectiva,
            $i->definicion->nombre,
            Cifra::indicador($i->definicion->unidad, $i->valor),
            Cifra::indicador($i->definicion->unidad, $i->definicion->meta),
            $i->semaforo === null ? 'Sin semáforo' : ucfirst($i->semaforo->situacion()),
            $i->tendencia->direccion(),
        ]]));
    }

    /** @param  array<string, list<IndicadorEvaluado>>  $perspectivas */
    private function mediciones(array $perspectivas): TablaInforme
    {
        return new TablaInforme('Mediciones', ['Perspectiva', 'Indicador', 'Fecha', 'Valor'], self::porIndicador($perspectivas, fn (string $perspectiva, IndicadorEvaluado $i) => array_map(fn (string $dia, float $valor) => [
            $perspectiva,
            $i->definicion->nombre,
            Fechas::formatear(DiaVisible::de($dia), 'fecha'),
            Cifra::indicador($i->definicion->unidad, $valor),
        ], array_keys($i->tendencia->valores), $i->tendencia->valores)));
    }

    private function entregables(Proyecto $proyecto): TablaInforme
    {
        $filas = [];
        foreach ($this->motor->estado($proyecto)->entregables as $entregable) {
            $filas[] = [$entregable->definicion->nombre, $entregable->definicion->obligatorio ? 'Obligatorio' : 'Opcional', $entregable->completado ? 'Completo' : 'Pendiente'];
        }

        return new TablaInforme('Entregables', ['Entregable', 'Tipo', 'Estado'], $filas);
    }

    /**
     * @param  array<string, list<IndicadorEvaluado>>  $perspectivas
     * @param  callable(string, IndicadorEvaluado): list<list<string|Cifra>>  $filas  filas de un indicador, con el nombre de su perspectiva
     * @return list<list<string|Cifra>>
     */
    private static function porIndicador(array $perspectivas, callable $filas): array
    {
        $todas = [];
        foreach ($perspectivas as $perspectiva => $indicadores) {
            foreach ($indicadores as $indicador) {
                array_push($todas, ...$filas(PerspectivaCmi::from($perspectiva)->etiqueta(), $indicador));
            }
        }

        return $todas;
    }
}
