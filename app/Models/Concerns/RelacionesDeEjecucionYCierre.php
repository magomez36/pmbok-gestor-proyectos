<?php

namespace App\Models\Concerns;

use App\Models\CostoReal;
use App\Models\EntregableProducto;
use App\Models\Incidente;
use App\Models\InformeCierre;
use App\Models\LeccionAprendida;
use App\Models\RegistroHoras;
use App\Models\SolicitudCambio;
use App\Models\Tarea;
use MongoDB\Laravel\Relations\HasMany;
use MongoDB\Laravel\Relations\HasOne;

/**
 * Relaciones de Proyecto con la información de Ejecución, Seguimiento y control y Cierre (specs 007 a 009; data-model.md).
 * Están en un trait para que Proyecto no acumule decenas de métodos; se usan igual: `$proyecto->riesgos`.
 */
trait RelacionesDeEjecucionYCierre
{
    /** @return HasMany<Tarea, $this> */
    public function tareas(): HasMany
    {
        return $this->hasMany(Tarea::class, 'proyecto_id');
    }

    /** @return HasMany<RegistroHoras, $this> */
    public function registrosHoras(): HasMany
    {
        return $this->hasMany(RegistroHoras::class, 'proyecto_id');
    }

    /** @return HasMany<CostoReal, $this> */
    public function costos(): HasMany
    {
        return $this->hasMany(CostoReal::class, 'proyecto_id');
    }

    /** @return HasMany<Incidente, $this> */
    public function incidentes(): HasMany
    {
        return $this->hasMany(Incidente::class, 'proyecto_id');
    }

    /** @return HasMany<EntregableProducto, $this> */
    public function entregablesProducto(): HasMany
    {
        return $this->hasMany(EntregableProducto::class, 'proyecto_id');
    }

    /** @return HasMany<SolicitudCambio, $this> */
    public function solicitudesCambio(): HasMany
    {
        return $this->hasMany(SolicitudCambio::class, 'proyecto_id');
    }

    /** @return HasMany<LeccionAprendida, $this> */
    public function lecciones(): HasMany
    {
        return $this->hasMany(LeccionAprendida::class, 'proyecto_id');
    }

    /** @return HasOne<InformeCierre, $this> */
    public function informeCierre(): HasOne
    {
        return $this->hasOne(InformeCierre::class, 'proyecto_id');
    }
}
