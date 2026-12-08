<?php

namespace App\Http\Requests\Control;

use App\Models\Proyecto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Base de los formularios de Seguimiento y control: solo el gerente del proyecto (spec 008, FR-016; research D-11). */
abstract class GestionControlRequest extends FormRequest
{
    public function authorize(): bool
    {
        Gate::authorize('proyecto.gestionar', $this->proyecto());

        return true;
    }

    protected function proyecto(): Proyecto
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);

        return $proyecto;
    }

    /** Texto validado de un campo; null si no se envió o está vacío. */
    protected function texto(string $campo): ?string
    {
        $valor = $this->validated($campo);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }
}
