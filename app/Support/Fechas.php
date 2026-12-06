<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Fechas visibles (AGENTS.md → "Sistema de diseño"; docs/sistema-de-diseno.md → "Fecha").
 *
 * Las fechas se guardan en UTC (config app.timezone) y se muestran en la zona de presentación
 * (config app.display_timezone, America/Guayaquil por defecto). Toda fecha que ve una persona pasa por aquí,
 * normalmente con el componente x-ui.fecha, para que todas las pantallas usen la misma zona y el mismo formato.
 */
final class Fechas
{
    /** Formatos disponibles: nombre => formato de Carbon. "larga" usa isoFormat en español. */
    public const FORMATOS = [
        'fecha' => 'd/m/Y',
        'fecha-hora' => 'd/m/Y H:i',
        'fecha-hora-segundos' => 'd/m/Y H:i:s',
        'larga' => 'dddd, D [de] MMMM [de] YYYY',
    ];

    /** Zona horaria en la que se muestran las fechas (no la de almacenamiento). */
    public static function zona(): string
    {
        return (string) config('app.display_timezone');
    }

    /** La misma fecha, convertida a la zona de presentación. */
    public static function local(DateTimeInterface $fecha): CarbonImmutable
    {
        return CarbonImmutable::instance($fecha)->setTimezone(self::zona());
    }

    /** El momento actual en la zona de presentación ("hoy" para la persona, no para el servidor). */
    public static function ahora(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zona());
    }

    /** Texto de la fecha en la zona de presentación; $vacio si no hay fecha. */
    public static function formatear(?DateTimeInterface $fecha, string $formato = 'fecha-hora', string $vacio = ''): string
    {
        if ($fecha === null) {
            return $vacio;
        }

        $local = self::local($fecha);

        return match ($formato) {
            'larga' => self::primeraMayuscula($local->locale('es')->isoFormat(self::FORMATOS['larga'])),
            'fecha', 'fecha-hora', 'fecha-hora-segundos' => $local->format(self::FORMATOS[$formato]),
            default => throw new InvalidArgumentException("Formato de fecha desconocido: {$formato}. Usa ".implode(', ', array_keys(self::FORMATOS)).'.'),
        };
    }

    /**
     * Valor del atributo datetime de <time>: el instante en UTC para los formatos con hora y el día local
     * (AAAA-MM-DD) para los de solo fecha, que es lo que se ve.
     */
    public static function atributoDatetime(DateTimeInterface $fecha, string $formato = 'fecha-hora'): string
    {
        return in_array($formato, ['fecha', 'larga'], true)
            ? self::local($fecha)->format('Y-m-d')
            : CarbonImmutable::instance($fecha)->utc()->toIso8601ZuluString();
    }

    private static function primeraMayuscula(string $texto): string
    {
        return mb_strtoupper(mb_substr($texto, 0, 1)).mb_substr($texto, 1);
    }
}
