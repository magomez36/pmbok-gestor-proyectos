<?php

namespace App\Services\Planificacion;

/**
 * Nivel de la severidad de un riesgo (spec 006, FR-021; research D-03). No se guarda: se calcula de la severidad.
 * Alta desde 15, el mismo umbral del indicador de riesgos altos abiertos (contratos de la 003 y spec 008).
 */
enum NivelRiesgo: string
{
    case Alta = 'alta';
    case Media = 'media';
    case Baja = 'baja';

    public const UMBRAL_ALTA = 15;

    public const UMBRAL_MEDIA = 8;

    public static function deSeveridad(int $severidad): self
    {
        return match (true) {
            $severidad >= self::UMBRAL_ALTA => self::Alta,
            $severidad >= self::UMBRAL_MEDIA => self::Media,
            default => self::Baja,
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alta => 'Alta',
            self::Media => 'Media',
            self::Baja => 'Baja',
        };
    }

    /** Tipo de x-ui.insignia; el texto siempre dice el nivel. */
    public function insignia(): string
    {
        return match ($this) {
            self::Alta => 'error',
            self::Media => 'advertencia',
            self::Baja => 'neutro',
        };
    }
}
