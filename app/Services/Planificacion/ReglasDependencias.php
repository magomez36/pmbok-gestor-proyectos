<?php

namespace App\Services\Planificacion;

use App\Models\Enums\TipoDependencia;
use Carbon\CarbonImmutable;

/**
 * Dependencias del cronograma, sin base de datos (spec 006, FR-013; research D-13).
 *
 * Cada actividad es `['id', 'nombre', 'inicio' => 'AAAA-MM-DD', 'fin' => 'AAAA-MM-DD', 'dependencias' => [['actividad_id',
 * 'tipo' => fs|ss|ff|sf, 'desfase_dias']]]`. Fin a inicio con desfase 0 permite empezar el mismo día en que termina la
 * predecesora (como el hito final de los datos de demostración).
 */
final class ReglasDependencias
{
    public const MENSAJE_SI_MISMA = 'Una actividad no puede depender de sí misma.';

    public const MENSAJE_AJENA = 'Elige como predecesoras actividades del cronograma de este proyecto.';

    public const MENSAJE_REPETIDA = 'Cada predecesora solo puede aparecer una vez.';

    /**
     * Primer problema de las dependencias de `$actividad` (nueva si su id es ''), o null.
     *
     * @param  array{id: string, nombre: string, inicio: string, fin: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}  $actividad
     * @param  list<array{id: string, nombre: string, inicio: string, fin: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}>  $todas
     */
    public static function error(array $actividad, array $todas): ?string
    {
        $porId = array_column($todas, null, 'id');
        $predecesoras = array_column($actividad['dependencias'], 'actividad_id');

        return match (true) {
            in_array($actividad['id'], $predecesoras, true) => self::MENSAJE_SI_MISMA,
            array_diff($predecesoras, array_keys($porId)) !== [] => self::MENSAJE_AJENA,
            count($predecesoras) !== count(array_unique($predecesoras)) => self::MENSAJE_REPETIDA,
            default => self::ciclo($actividad, $porId) ?? self::incumplida($actividad, $porId),
        };
    }

    /**
     * Todas las dependencias que no se respetan en el cronograma (cambiar una predecesora puede romper a sus sucesoras).
     *
     * @param  list<array{id: string, nombre: string, inicio: string, fin: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}>  $todas
     * @return list<string>
     */
    public static function incumplidas(array $todas): array
    {
        $porId = array_column($todas, null, 'id');
        $mensajes = [];

        foreach ($todas as $actividad) {
            foreach ($actividad['dependencias'] as $dependencia) {
                $mensaje = isset($porId[$dependencia['actividad_id']]) ? self::comprobar($actividad, $porId[$dependencia['actividad_id']], $dependencia) : null;
                if ($mensaje !== null) {
                    $mensajes[] = $mensaje;
                }
            }
        }

        return $mensajes;
    }

    /**
     * @param  array{id: string, nombre: string, inicio: string, fin: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}  $actividad
     * @param  array<string, array{id: string, nombre: string, inicio: string, fin: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}>  $porId
     */
    private static function incumplida(array $actividad, array $porId): ?string
    {
        foreach ($actividad['dependencias'] as $dependencia) {
            $mensaje = self::comprobar($actividad, $porId[$dependencia['actividad_id']], $dependencia);
            if ($mensaje !== null) {
                return $mensaje;
            }
        }

        return null;
    }

    /**
     * @param  array{nombre: string, inicio: string, fin: string}  $actividad
     * @param  array{nombre: string, inicio: string, fin: string}  $predecesora
     * @param  array{actividad_id: string, tipo: string, desfase_dias: int}  $dependencia
     */
    private static function comprobar(array $actividad, array $predecesora, array $dependencia): ?string
    {
        $tipo = TipoDependencia::from($dependencia['tipo']);
        [$desde, $hasta] = match ($tipo) {
            TipoDependencia::FinInicio => [$predecesora['fin'], 'inicio'],
            TipoDependencia::InicioInicio => [$predecesora['inicio'], 'inicio'],
            TipoDependencia::FinFin => [$predecesora['fin'], 'fin'],
            TipoDependencia::InicioFin => [$predecesora['inicio'], 'fin'],
        };
        $minima = CarbonImmutable::parse($desde, 'UTC')->addDays($dependencia['desfase_dias']);

        if ($actividad[$hasta] >= $minima->toDateString()) {
            return null;
        }

        $verbo = $hasta === 'inicio' ? 'empezar' : 'terminar';

        return "«{$actividad['nombre']}» depende de «{$predecesora['nombre']}» (".mb_strtolower($tipo->etiqueta()).") y no puede {$verbo} antes del {$minima->format('d/m/Y')}.";
    }

    /**
     * Si alguna predecesora depende, directa o indirectamente, de la actividad, hay un ciclo.
     *
     * @param  array{id: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}  $actividad
     * @param  array<string, array{id: string, nombre: string, dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}>  $porId
     */
    private static function ciclo(array $actividad, array $porId): ?string
    {
        if ($actividad['id'] === '') {
            return null;
        }

        foreach ($actividad['dependencias'] as $dependencia) {
            if (self::alcanza($dependencia['actividad_id'], $actividad['id'], $porId, [])) {
                return "Las dependencias forman un ciclo: «{$porId[$dependencia['actividad_id']]['nombre']}» ya depende, directa o indirectamente, de esta actividad.";
            }
        }

        return null;
    }

    /**
     * @param  array<string, array{dependencias: list<array{actividad_id: string, tipo: string, desfase_dias: int}>}>  $porId
     * @param  array<string, true>  $visitadas
     */
    private static function alcanza(string $desde, string $objetivo, array $porId, array $visitadas): bool
    {
        if ($desde === $objetivo) {
            return true;
        }

        if (isset($visitadas[$desde]) || ! isset($porId[$desde])) {
            return false;
        }

        $visitadas[$desde] = true;

        foreach ($porId[$desde]['dependencias'] as $dependencia) {
            if (self::alcanza($dependencia['actividad_id'], $objetivo, $porId, $visitadas)) {
                return true;
            }
        }

        return false;
    }
}
