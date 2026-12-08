<?php

namespace App\Services\Cmi\Exportacion;

use App\Models\Enums\Fase;
use App\Models\Enums\UnidadIndicador;
use App\Services\Cmi\FichaCmi;
use App\Services\Cmi\ResumenCmi;
use App\Services\Cmi\Semaforo;
use App\Services\Portafolio\ResumenPortafolio;
use App\Support\Fechas;

/** El cuadro general como informe, con el mismo resumen que su pantalla y todos los proyectos (spec 010, FR-009, FR-010). */
class InformeGeneral
{
    public function __construct(private readonly ResumenPortafolio $portafolio) {}

    public function de(ResumenCmi $resumen, bool $esSuperadmin): Informe
    {
        return new Informe(
            $esSuperadmin ? 'Cuadro de mando del portafolio' : 'Mi cuadro de mando',
            'cuadro-de-mando-'.Fechas::ahora()->toDateString(),
            array_values(array_filter([
                $this->resumen($resumen),
                $this->alertas($resumen),
                new TablaInforme('Por fase', ['Fase', 'Proyectos'], array_map(
                    fn (string $fase, int $cuantos) => [Fase::from($fase)->etiqueta(), Cifra::cantidad($cuantos)],
                    array_keys($resumen->porFase),
                    array_values($resumen->porFase),
                )),
                $esSuperadmin ? $this->porGerente($resumen) : null,
                $this->ranking($resumen),
            ])),
        );
    }

    private function resumen(ResumenCmi $resumen): TablaInforme
    {
        return new TablaInforme('Resumen', ['Dato', 'Valor'], [
            ['Datos al', Fechas::formatear(Fechas::ahora(), 'fecha')],
            ['Proyectos abiertos', Cifra::cantidad($resumen->abiertos)],
            ...array_map(fn (Semaforo $color) => ['En '.mb_strtolower($color->etiqueta()), Cifra::cantidad($resumen->porSalud[$color->value])], Semaforo::cases()),
            ['Cerrados', Cifra::cantidad($resumen->cerrados)],
            ['Presupuesto total (USD)', Cifra::dinero($resumen->presupuesto)],
            ['Ejecutado (USD)', Cifra::dinero($resumen->ejecutado)],
            ['Parte ejecutada', Cifra::indicador(UnidadIndicador::Porcentaje, $resumen->porcentajeEjecutado())],
        ]);
    }

    private function alertas(ResumenCmi $resumen): TablaInforme
    {
        return new TablaInforme('Alertas', ['Proyecto', 'Gerente', 'Salud', 'Motivos'], array_map(fn (FichaCmi $ficha) => [
            $ficha->proyecto->descripcionCorta(),
            $ficha->proyecto->gerente->name ?? 'Sin gerente',
            $ficha->salud->semaforo->etiqueta(),
            implode(' · ', $ficha->alertas),
        ], $resumen->conAlertas));
    }

    private function porGerente(ResumenCmi $resumen): TablaInforme
    {
        return new TablaInforme('Por gerente', ['Gerente', 'Proyectos', 'En verde', 'En amarillo', 'En rojo'], array_map(fn (array $gerente) => [
            $gerente['nombre'],
            Cifra::cantidad($gerente['total']),
            Cifra::cantidad($gerente['verde']),
            Cifra::cantidad($gerente['amarillo']),
            Cifra::cantidad($gerente['rojo']),
        ], $resumen->porGerente));
    }

    private function ranking(ResumenCmi $resumen): TablaInforme
    {
        $obligatorios = $this->portafolio->obligatoriosDe(array_map(fn (FichaCmi $ficha) => $ficha->proyecto, $resumen->ranking));

        return new TablaInforme(
            'Ranking de salud',
            ['Puesto', 'Proyecto', 'Fase', 'Estado', 'Días en la fase', 'Entregables obligatorios', 'CPI', 'SPI', 'Salud'],
            array_map(function (FichaCmi $ficha) use ($resumen, $obligatorios) {
                $proyecto = $ficha->proyecto;
                $puesto = $resumen->puesto($ficha);
                $suyos = $obligatorios[$proyecto->id] ?? null;

                return [
                    $puesto === null ? 'Cerrado' : Cifra::cantidad($puesto),
                    $proyecto->descripcionCorta(),
                    $proyecto->fase->etiqueta(),
                    $proyecto->estado->etiqueta(),
                    $ficha->dias === null ? 'No aplica' : Cifra::cantidad($ficha->dias),
                    $suyos === null ? 'No aplica' : "{$suyos['completos']} de {$suyos['total']}",
                    Cifra::indicador(UnidadIndicador::Indice, $ficha->desempeno->cpi),
                    Cifra::indicador(UnidadIndicador::Indice, $ficha->desempeno->spi),
                    $ficha->salud->semaforo->etiqueta().': '.$ficha->salud->explicacion,
                ];
            }, $resumen->ranking),
        );
    }
}
