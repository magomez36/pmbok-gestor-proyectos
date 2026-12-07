<?php

namespace App\Contracts\Indicadores;

/**
 * Los 14 KPIs del cuadro de mando de un proyecto, por perspectiva (contracts/indicadores.md;
 * prompt.md §4). Porcentajes de 0 a 100; null cuando no se pueden calcular.
 */
final readonly class KpisProyecto
{
    public function __construct(
        public string $proyectoId,
        public ValorGanado $valorGanado,
        // Financiera
        public ?float $cpi,
        public ?float $desviacionPresupuesto,
        public ?float $eacFrenteBac,
        // Cliente e interesados
        public ?float $entregablesAceptados,
        public ?float $satisfaccionSponsor,
        public int $incidentesClienteAbiertos,
        // Procesos internos
        public ?float $spi,
        public ?float $hitosCumplidos,
        public int $cambiosAprobados,
        public int $cambiosRechazados,
        public int $riesgosAltosAbiertos,
        // Aprendizaje y crecimiento
        public int $leccionesRegistradas,
        public ?float $horasCapacitacion,
        public ?float $rotacionEquipo,
    ) {}

    /**
     * Valor de cada KPI por su clave en el catálogo indicadores_kpi, para recorrer el catálogo
     * (meta, umbrales, perspectiva) sin conocer las propiedades.
     *
     * @return array<string, int|float|null>
     */
    public function valores(): array
    {
        return [
            'cpi' => $this->cpi,
            'desviacion_presupuesto' => $this->desviacionPresupuesto,
            'eac_frente_bac' => $this->eacFrenteBac,
            'entregables_aceptados' => $this->entregablesAceptados,
            'satisfaccion_sponsor' => $this->satisfaccionSponsor,
            'incidentes_cliente_abiertos' => $this->incidentesClienteAbiertos,
            'spi' => $this->spi,
            'hitos_cumplidos' => $this->hitosCumplidos,
            'cambios_aprobados' => $this->cambiosAprobados,
            'cambios_rechazados' => $this->cambiosRechazados,
            'riesgos_altos_abiertos' => $this->riesgosAltosAbiertos,
            'lecciones_registradas' => $this->leccionesRegistradas,
            'horas_capacitacion' => $this->horasCapacitacion,
            'rotacion_equipo' => $this->rotacionEquipo,
        ];
    }
}
