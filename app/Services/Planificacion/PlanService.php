<?php

namespace App\Services\Planificacion;

use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * Plan del proyecto: enfoque de desarrollo y criterios de calidad y de aceptación (spec 006, historias 1 y 8;
 * FR-004, FR-024; data-model.md → planes_proyecto). Lo congela la aprobación (grupo `plan`, research D-01).
 */
class PlanService
{
    use RegistraEnBitacora;

    public const TIPOS = ['calidad' => 'criterios_calidad', 'aceptacion' => 'criterios_aceptacion'];

    public const MAXIMO_CRITERIOS = 30;

    public const SIN_PLAN = 'Elige antes el enfoque de desarrollo: con él se crea el plan del proyecto.';

    public const MENSAJE_CRITERIO_CAMBIADO = 'El criterio cambió mientras lo editabas: revisa la lista y vuelve a intentarlo.';

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly ReglasPlanificacion $reglas,
    ) {}

    public function delProyecto(Proyecto $proyecto): ?PlanProyecto
    {
        return PlanProyecto::query()->where('proyecto_id', $proyecto->id)->first();
    }

    /**
     * Crea el plan la primera vez (sin criterios ni aprobación) o cambia su enfoque.
     *
     * @param  array{enfoque: EnfoqueDesarrollo, justificacion_enfoque: string}  $datos
     */
    public function guardarEnfoque(Proyecto $proyecto, array $datos): PlanProyecto
    {
        return $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($datos) {
            $plan = $this->delProyecto($proyecto);
            $antes = $plan === null ? [] : ['enfoque' => $plan->enfoque, 'justificacion_enfoque' => $plan->justificacion_enfoque];

            $plan ??= new PlanProyecto(['proyecto_id' => $proyecto->id, 'criterios_calidad' => [], 'criterios_aceptacion' => [], 'aprobado_en' => null, 'aprobado_por' => null]);
            $plan->fill($datos)->save();

            $cambios = Cambios::entre($antes, $datos, ['enfoque', 'justificacion_enfoque']);
            if ($cambios !== []) {
                $this->auditoria->registrar('planificacion.enfoque.guardado', 'Enfoque de desarrollo guardado', self::elemento($plan, $proyecto), $cambios, proyectoId: $proyecto->id);
            }

            return $plan;
        });
    }

    /**
     * Elementos del alcance de un tipo que el enfoque elegido no admite (FR-008; caso límite "cambio de enfoque").
     *
     * @return Collection<int, ElementoAlcance>
     */
    public function elementosQueNoEncajan(Proyecto $proyecto): Collection
    {
        $plan = $this->delProyecto($proyecto);

        if ($plan === null) {
            return new Collection;
        }

        $permitidos = array_map(fn ($tipo) => $tipo->value, ArbolAlcance::tiposPermitidos($plan->enfoque));

        return ElementoAlcance::query()->where('proyecto_id', $proyecto->id)->whereNotIn('tipo', $permitidos)->orderBy('codigo')->get();
    }

    /**
     * Añade un criterio de calidad (`descripcion`, `metrica`, `objetivo`) o de aceptación (`descripcion`) (FR-024).
     *
     * @param  array<string, string>  $criterio
     */
    public function agregarCriterio(Proyecto $proyecto, string $tipo, array $criterio): void
    {
        $this->cambiarCriterios($proyecto, $tipo, function (array $lista) use ($tipo, $criterio) {
            $nombre = $tipo === 'calidad' ? 'criterios de calidad' : 'criterios de aceptación';
            $this->reglas->exigir(count($lista) >= self::MAXIMO_CRITERIOS ? 'Hay como máximo '.self::MAXIMO_CRITERIOS." {$nombre}." : null, 'criterio');

            return [[...$lista, $criterio], 'planificacion.criterio.creado', 'Alta de un criterio', null, $criterio];
        });
    }

    /**
     * Edita el criterio de la posición `$indice` si su descripción sigue siendo `$original` (research D-20).
     *
     * @param  array<string, string>  $criterio
     */
    public function editarCriterio(Proyecto $proyecto, string $tipo, int $indice, string $original, array $criterio): void
    {
        $this->cambiarCriterios($proyecto, $tipo, function (array $lista) use ($indice, $original, $criterio) {
            $anterior = $this->criterioVigente($lista, $indice, $original);
            $lista[$indice] = $criterio;

            return [$lista, 'planificacion.criterio.editado', 'Edición de un criterio', $anterior, $criterio];
        });
    }

    public function eliminarCriterio(Proyecto $proyecto, string $tipo, int $indice, string $original): void
    {
        $this->cambiarCriterios($proyecto, $tipo, function (array $lista) use ($indice, $original) {
            $anterior = $this->criterioVigente($lista, $indice, $original);
            array_splice($lista, $indice, 1);

            return [$lista, 'planificacion.criterio.eliminado', 'Baja de un criterio', $anterior, null];
        });
    }

    /**
     * Cambia una de las listas de criterios del plan en la transacción común y lo registra en la bitácora.
     *
     * @param  Closure(list<array<string, string>>): array{0: list<array<string, string>>, 1: string, 2: string, 3: array<string, string>|null, 4: array<string, string>|null}  $cambio
     */
    private function cambiarCriterios(Proyecto $proyecto, string $tipo, Closure $cambio): void
    {
        $campo = self::TIPOS[$tipo] ?? throw new InvalidArgumentException("Tipo de criterio desconocido: {$tipo}.");

        $this->reglas->cambiar($proyecto->id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) use ($campo, $tipo, $cambio) {
            $plan = $this->delProyecto($proyecto);
            $this->reglas->exigir($plan === null ? self::SIN_PLAN : null);

            [$lista, $accion, $descripcion, $anterior, $nuevo] = $cambio($plan->{$campo} ?? []);
            $plan->{$campo} = $lista;
            $plan->save();

            $this->auditoria->registrar($accion, $descripcion, self::elemento($plan, $proyecto), [new Cambio('criterio', $anterior, $nuevo)], ['tipo' => $tipo], $proyecto->id);
        });
    }

    /**
     * @param  list<array<string, string>>  $lista
     * @return array<string, string>
     */
    private function criterioVigente(array $lista, int $indice, string $original): array
    {
        $actual = $lista[$indice] ?? null;
        $this->reglas->exigir($actual === null || $actual['descripcion'] !== $original ? self::MENSAJE_CRITERIO_CAMBIADO : null, 'criterio');

        return $actual;
    }

    public static function elemento(PlanProyecto $plan, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Plan del proyecto', $plan->id, "Plan de {$proyecto->codigo}");
    }
}
