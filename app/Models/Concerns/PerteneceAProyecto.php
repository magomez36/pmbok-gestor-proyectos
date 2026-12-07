<?php

namespace App\Models\Concerns;

use App\Models\Proyecto;
use MongoDB\Laravel\Relations\BelongsTo;

/**
 * Información que pertenece a un proyecto (spec 003, research D-15). Da la relación `proyecto()` e
 * implementa AsignadoAGerente delegando en el proyecto, de modo que la regla de acceso de la 002
 * (Gates `proyecto.*` y PoliticaDeProyecto) se aplica sin código adicional.
 *
 * Quien lo usa declara `implements AsignadoAGerente` y el campo `proyecto_id` (cadena).
 *
 * @property string $proyecto_id
 * @property-read Proyecto|null $proyecto
 */
trait PerteneceAProyecto
{
    /** @return BelongsTo<Proyecto, $this> */
    public function proyecto(): BelongsTo
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function gerenteAsignadoId(): ?string
    {
        return $this->proyecto?->gerenteAsignadoId();
    }
}
