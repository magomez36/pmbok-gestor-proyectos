<?php

namespace Tests\Feature\Ejecucion\Soporte;

use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Feature\Planificacion\Soporte\Planificacion;

/**
 * Ayudas de los tests de la spec 007.
 */
final class Ejecucion
{
    public const TAREAS = 'ejecucion.tareas';

    public const TRABAJO = 'ejecucion.registro_trabajo';

    public const INCIDENTES = 'ejecucion.registro_incidentes';

    public const ENTREGAS = 'ejecucion.entregas_cliente';

    /** Fija "ahora" a las 22:00 de Ecuador del 15/03/2027 (ya es 16/03 en UTC): los tests no dependen del reloj. */
    public static function fijarHora(string $momento = '2027-03-16 03:00:00'): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse($momento, 'UTC'));
        Carbon::setTestNow(Carbon::parse($momento, 'UTC'));
    }

    /**
     * Proyecto en Ejecución con la planificación completa de la 006 (dos miembros, actividades «Análisis», «Desarrollo» y
     * un hito, partidas con BAC 3.000.000 centavos).
     *
     * @return array{proyecto: Proyecto, partes: array<string, mixed>}
     */
    public static function proyecto(User $gerente, Fase $fase = Fase::Ejecucion, string $codigo = 'PRY-700'): array
    {
        $proyecto = Proyecto::factory()->paraGerente($gerente)->enFase($fase)->create(['codigo' => $codigo]);

        return ['proyecto' => $proyecto, 'partes' => Planificacion::completa($proyecto)];
    }

    public static function hacerFallarLaBitacora(): void
    {
        RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));
    }

    public static function entregableCompleto(Proyecto $proyecto, string $clave): bool
    {
        return (bool) EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('clave', $clave)->value('completado');
    }

    public static function registro(string $accion): ?RegistroAuditoria
    {
        return RegistroAuditoria::query()->where('accion', $accion)->orderBy('ocurrido_en', 'desc')->orderBy('_id', 'desc')->first();
    }

    public static function cuenta(string $accion): int
    {
        return RegistroAuditoria::query()->where('accion', $accion)->count();
    }

    /** @return array<string, array{0: mixed, 1: mixed}> */
    public static function cambios(?RegistroAuditoria $registro): array
    {
        $cambios = [];
        foreach ($registro->cambios ?? [] as $cambio) {
            $cambios[$cambio['campo']] = [$cambio['anterior'], $cambio['nuevo']];
        }

        return $cambios;
    }

    /** @return array<string, list<string>> */
    public static function errores(callable $accion): array
    {
        try {
            $accion();
        } catch (ValidationException $error) {
            return $error->errors();
        }

        return [];
    }
}
