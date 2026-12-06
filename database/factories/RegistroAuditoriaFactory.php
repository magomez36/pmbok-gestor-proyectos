<?php

namespace Database\Factories;

use App\Models\RegistroAuditoria;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistroAuditoria>
 */
class RegistroAuditoriaFactory extends Factory
{
    protected $model = RegistroAuditoria::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ocurrido_en' => now(),
            'accion' => 'acceso.sesion.iniciada',
            'descripcion_accion' => 'Inicio de sesión',
            'actor_id' => null,
            'actor_nombre' => 'Sistema',
            'actor_correo' => null,
            'actor_rol' => null,
            'elemento_tipo' => null,
            'elemento_id' => null,
            'elemento_descripcion' => null,
            'proyecto_id' => null,
            'cambios' => [],
            'datos' => [],
            'ip' => null,
            'navegador' => null,
        ];
    }
}
