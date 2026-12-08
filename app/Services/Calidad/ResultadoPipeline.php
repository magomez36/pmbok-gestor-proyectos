<?php

namespace App\Services\Calidad;

use App\Services\Observabilidad\MetricasPr;

/**
 * Datos del comentario del PR (data-model.md, ResultadoPipeline).
 */
final readonly class ResultadoPipeline
{
    /**
     * @param  array<string, string>  $pasos  paso => success|failure|skipped|cancelled
     * @param  array{total: int, superados: int, fallidos: int, omitidos: int}|null  $tests
     * @param  'OK'|'ERROR'|'NONE'  $qualityGate
     * @param  list<AparicionMarca>  $marcas
     */
    public function __construct(
        public array $pasos,
        public ?array $tests,
        public ?float $coberturaGlobal,
        public ?float $coberturaCodigoNuevo,
        public string $qualityGate,
        public ?string $enlaceSonar,
        public array $marcas,
        public ?IssuesSonar $issuesSonar = null,
        public ?string $enlaceIssues = null,
        public ?MetricasPr $monitoreo = null,
        public ?string $enlaceCaptura = null,
        public ?string $enlaceEjecucion = null,
        public ?string $motivoMonitoreo = null,
    ) {}
}
