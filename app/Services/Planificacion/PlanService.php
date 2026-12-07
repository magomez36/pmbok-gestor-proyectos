<?php

namespace App\Services\Planificacion;

use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Database\Eloquent\Collection;

/**
 * Plan del proyecto: enfoque de desarrollo y criterios de calidad y de aceptación (spec 006, historias 1 y 8;
 * FR-004, FR-024; data-model.md → planes_proyecto). Lo congela la aprobación (grupo `plan`, research D-01).
 */
class PlanService
{
    use RegistraEnBitacora;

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

    public static function elemento(PlanProyecto $plan, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Plan del proyecto', $plan->id, "Plan de {$proyecto->codigo}");
    }
}
