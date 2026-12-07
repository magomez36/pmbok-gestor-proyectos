<?php

namespace App\Services\Cmi;

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use App\Services\Portafolio\ResumenPortafolio;

/**
 * Cuadro de mando de un proyecto y de los proyectos que ve una persona (spec 005; research D-04, D-14).
 * Solo lee. El acceso a un proyecto concreto lo autoriza el controlador; el del conjunto, `para()`.
 */
class CuadroDeMando
{
    public const ALERTA_EN_PAUSA = 'Proyecto en pausa';

    public const ALERTA_SIN_MEDICIONES = 'Sin mediciones de costo ni de cronograma';

    public function __construct(
        private readonly AccesoProyectos $acceso,
        private readonly LectorDesempeno $lector,
        private readonly EvaluadorSalud $evaluador,
    ) {}

    public function deProyecto(Proyecto $proyecto): FichaCmi
    {
        return $this->fichas([$proyecto])[0];
    }

    /** Resumen de todos los proyectos (Superadmin) o de los asignados (gerente) (FR-009 a FR-011, FR-014). */
    public function para(User $usuario): ResumenCmi
    {
        $proyectos = $this->acceso->limitarConsulta(Proyecto::query(), $usuario)->with('gerente')->orderBy('nombre')->get();

        return new ResumenCmi($this->fichas(array_values($proyectos->all())));
    }

    /**
     * @param  list<Proyecto>  $proyectos
     * @return list<FichaCmi>
     */
    private function fichas(array $proyectos): array
    {
        $desempenos = $this->lector->de($proyectos);

        return array_map(function (Proyecto $proyecto) use ($desempenos) {
            $desempeno = $desempenos[$proyecto->id];
            $salud = $this->evaluador->evaluar($desempeno);

            return new FichaCmi($proyecto, $desempeno, $salud, ResumenPortafolio::diasEnFase($proyecto), $this->alertas($proyecto, $salud));
        }, $proyectos);
    }

    /**
     * Motivos por los que el proyecto necesita atención (research D-04). Uno cerrado ya no admite acciones.
     *
     * @return list<string>
     */
    private function alertas(Proyecto $proyecto, Salud $salud): array
    {
        if ($proyecto->estaCerrado()) {
            return [];
        }

        return array_values(array_filter([
            $salud->semaforo === Semaforo::Verde ? null : $salud->explicacion,
            ! $salud->medida && $proyecto->fase->numero() >= Fase::Ejecucion->numero() ? self::ALERTA_SIN_MEDICIONES : null,
            $proyecto->estaEnPausa() ? self::ALERTA_EN_PAUSA : null,
        ]));
    }
}
