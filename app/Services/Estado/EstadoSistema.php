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
        public ?string $commit,
        public string $entorno,
        public CarbonImmutable $comprobadoEn,
        public array $dependencias,
    ) {}

    /** Commit abreviado a 7 caracteres para mostrarlo en la página (spec 011, D-22). */
    public function commitCorto(): ?string
    {
        return $this->commit === null ? null : substr($this->commit, 0, 7);
    }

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
     * @return array{aplicacion: string, version: string, commit: string|null, entorno: string, comprobado_en: string, estado: string, dependencias: list<array{nombre: string, estado: string, latencia_ms: int|null}>}
     */
    public function toArray(): array
    {
        return [
            'aplicacion' => $this->aplicacion,
            'version' => $this->version,
            'commit' => $this->commit,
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
