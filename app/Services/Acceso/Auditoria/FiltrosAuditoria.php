<?php

namespace App\Services\Acceso\Auditoria;

use App\Support\Fechas;
use Carbon\CarbonImmutable;

/**
 * Filtros de la consulta de la bitácora (contracts/auditoria.md → "ConsultaAuditoria").
 * Las fechas están en la zona de visualización y son inclusivas (research D-19).
 */
final readonly class FiltrosAuditoria
{
    /** Valor de `persona` que selecciona las entradas sin usuario (visitantes y procesos del sistema). */
    public const VISITANTE = 'visitante';

    public function __construct(
        public ?string $persona = null,
        public ?string $accion = null,
        public ?string $tipo = null,
        public ?CarbonImmutable $desde = null,
        public ?CarbonImmutable $hasta = null,
    ) {}

    /**
     * @param  array{persona?: string|null, accion?: string|null, tipo?: string|null, desde?: string|null, hasta?: string|null}  $valores
     */
    public static function desdeFormulario(array $valores): self
    {
        $zona = Fechas::zona();
        $fecha = fn (?string $valor) => $valor === null || $valor === '' ? null : CarbonImmutable::createFromFormat('Y-m-d', $valor, $zona)?->startOfDay();

        return new self(
            persona: ($valores['persona'] ?? null) ?: null,
            accion: ($valores['accion'] ?? null) ?: null,
            tipo: ($valores['tipo'] ?? null) ?: null,
            desde: $fecha($valores['desde'] ?? null),
            hasta: $fecha($valores['hasta'] ?? null),
        );
    }
}
