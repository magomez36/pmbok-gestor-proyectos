<?php

namespace App\Models\Concerns;

use App\Models\ActaConstitucion;
use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\ElementoAlcance;
use App\Models\Interesado;
use App\Models\LineaBase;
use App\Models\MiembroEquipo;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Riesgo;
use MongoDB\Laravel\Relations\HasMany;
use MongoDB\Laravel\Relations\HasOne;

/**
 * Relaciones de Proyecto con la información de Inicio y Planificación (specs 004 y 006; data-model.md).
 * Están en un trait para que Proyecto no acumule decenas de métodos; se usan igual: `$proyecto->riesgos`.
 */
trait RelacionesDeInicioYPlanificacion
{
    /** @return HasOne<ActaConstitucion, $this> */
    public function acta(): HasOne
    {
        return $this->hasOne(ActaConstitucion::class, 'proyecto_id');
    }

    /** @return HasMany<Interesado, $this> */
    public function interesados(): HasMany
    {
        return $this->hasMany(Interesado::class, 'proyecto_id');
    }

    /** @return HasOne<PlanProyecto, $this> */
    public function plan(): HasOne
    {
        return $this->hasOne(PlanProyecto::class, 'proyecto_id');
    }

    /** @return HasMany<MiembroEquipo, $this> */
    public function miembros(): HasMany
    {
        return $this->hasMany(MiembroEquipo::class, 'proyecto_id');
    }

    /** @return HasMany<ElementoAlcance, $this> */
    public function elementosAlcance(): HasMany
    {
        return $this->hasMany(ElementoAlcance::class, 'proyecto_id');
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'proyecto_id');
    }

    /** @return HasMany<PartidaPresupuesto, $this> */
    public function partidas(): HasMany
    {
        return $this->hasMany(PartidaPresupuesto::class, 'proyecto_id');
    }

    /** @return HasMany<AsignacionRaci, $this> */
    public function asignacionesRaci(): HasMany
    {
        return $this->hasMany(AsignacionRaci::class, 'proyecto_id');
    }

    /** @return HasMany<Riesgo, $this> */
    public function riesgos(): HasMany
    {
        return $this->hasMany(Riesgo::class, 'proyecto_id');
    }

    /** @return HasMany<Comunicacion, $this> */
    public function comunicaciones(): HasMany
    {
        return $this->hasMany(Comunicacion::class, 'proyecto_id');
    }

    /** @return HasMany<LineaBase, $this> */
    public function lineasBase(): HasMany
    {
        return $this->hasMany(LineaBase::class, 'proyecto_id');
    }
}
