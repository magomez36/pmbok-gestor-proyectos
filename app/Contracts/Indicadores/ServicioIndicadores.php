<?php

namespace App\Contracts\Indicadores;

use App\Models\Proyecto;
use Carbon\CarbonImmutable;

/**
 * Servicio de valor ganado (EVM) y KPIs del cuadro de mando (spec 003, contracts/indicadores.md;
 * research D-16; FR-031). La 003 lo define sin implementarlo; la spec 008 lo implementa y registra el
 * binding en AppServiceProvider; la 005 y la 010 lo usan (con Tests\Dobles\Indicadores\ServicioIndicadoresDePrueba
 * mientras la 008 no esté en main). Cambiarlo es un cambio de contrato (ADR 0001).
 */
interface ServicioIndicadores
{
    /**
     * Valor ganado de un proyecto en una fecha de corte (día del calendario, incluido).
     * Si el proyecto no tiene línea base de costo vigente, BAC y PV son 0 y los índices null.
     */
    public function valorGanado(Proyecto $proyecto, CarbonImmutable $fechaCorte): ValorGanado;

    /** Los 14 KPIs del CMI de prompt.md §4 (cuatro perspectivas) de un proyecto en una fecha de corte. */
    public function kpisDeProyecto(Proyecto $proyecto, CarbonImmutable $fechaCorte): KpisProyecto;

    /**
     * KPIs agregados de un conjunto de proyectos (el que el usuario puede ver: quien llama aplica
     * AccesoProyectos::limitarConsulta antes).
     *
     * @param  iterable<Proyecto>  $proyectos
     */
    public function kpisDePortafolio(iterable $proyectos, CarbonImmutable $fechaCorte): KpisPortafolio;
}
