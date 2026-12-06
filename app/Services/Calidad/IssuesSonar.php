<?php

namespace App\Services\Calidad;

/** Issues nuevos del análisis de SonarQube Cloud: el total y la primera página (spec 003, research D-24). */
final readonly class IssuesSonar
{
    /**
     * @param  list<IssueSonar>  $lista
     */
    public function __construct(
        public int $total,
        public array $lista,
    ) {}
}
