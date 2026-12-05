<?php

namespace App\Services\Estado;

use Carbon\CarbonImmutable;

/**
 * Resultado de una comprobación de salud (data-model.md, EstadoSistema).
 */
final readonly class EstadoSistema
{
    /**
     * @param  list<EstadoDependencia>  $dependencias
     */
    public function __construct(
        public string $aplicacion,
        public string $version,
        public string $entorno,
        public CarbonImmutable $comprobadoEn,
        public array $dependencias,
    ) {}

    public function estado(): EstadoGlobal
    {
        foreach ($this->dependencias as $dependencia) {
            if (! $dependencia->estaOperativa()) {
                return EstadoGlobal::Degradado;
            }
        }

        return EstadoGlobal::Operativo;
    }

    public function codigoHttp(): int
    {
        return $this->estado()->codigoHttp();
    }

    /**
     * Representación del contrato JSON (contracts/estado-http.md).
     *
     * @return array{aplicacion: string, version: string, entorno: string, comprobado_en: string, estado: string, dependencias: list<array{nombre: string, estado: string, latencia_ms: int|null}>}
     */
    public function toArray(): array
    {
        return [
            'aplicacion' => $this->aplicacion,
            'version' => $this->version,
            'entorno' => $this->entorno,
            'comprobado_en' => $this->comprobadoEn->utc()->toIso8601ZuluString(),
            'estado' => $this->estado()->value,
            'dependencias' => array_map(
                fn (EstadoDependencia $dependencia): array => $dependencia->toArray(),
                $this->dependencias,
            ),
        ];
    }
}
