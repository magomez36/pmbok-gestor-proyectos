<?php

namespace App\Http\Requests\Ejecucion;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;

/**
 * Entregable al cliente (spec 007, FR-018; data-model.md → EntregableProducto.nombre, .descripcion,
 * .elemento_alcance_id). Que el elemento sea del proyecto lo comprueba EntregasService.
 */
class GuardarEntregableRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'elemento_alcance_id' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['nombre' => 'nombre', 'descripcion' => 'descripción', 'elemento_alcance_id' => 'elemento del alcance'];
    }

    /** @return array{nombre: string, descripcion: string|null, elemento_alcance_id: string|null} */
    public function datosValidados(): array
    {
        return [
            'nombre' => trim((string) $this->validated('nombre')),
            'descripcion' => $this->textoOpcional('descripcion'),
            'elemento_alcance_id' => $this->textoOpcional('elemento_alcance_id'),
        ];
    }
}
