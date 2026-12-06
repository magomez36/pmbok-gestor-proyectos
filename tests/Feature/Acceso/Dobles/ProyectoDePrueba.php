<?php

namespace Tests\Feature\Acceso\Dobles;

use App\Services\Acceso\Proyectos\AsignadoAGerente;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Doble de un proyecto (spec 002, data-model.md → "Doble de prueba"; research D-15).
 * Solo existe en los tests para probar la regla de acceso; la 003 crea el modelo Proyecto real.
 *
 * @property string $nombre
 * @property string|null $gerente_id
 */
class ProyectoDePrueba extends Model implements AsignadoAGerente
{
    protected $connection = 'mongodb';

    protected $table = 'proyectos_prueba';

    protected $fillable = ['nombre', 'gerente_id'];

    public function gerenteAsignadoId(): ?string
    {
        return $this->gerente_id;
    }
}
