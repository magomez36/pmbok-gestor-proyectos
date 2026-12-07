<?php

namespace App\Http\Requests\Portafolio;

use App\Models\Proyecto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Completar o reabrir a mano un entregable manual (spec 003, FR-015): comentario o motivo obligatorio. */
class ComentarioEntregableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);
        Gate::authorize('gestionarEntregables', $proyecto);

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['comentario' => ['required', 'string', 'max:1000']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['comentario' => $this->routeIs('proyectos.entregables.reabrir') ? 'motivo' : 'comentario'];
    }

    public function comentario(): string
    {
        return $this->string('comentario')->trim()->value();
    }
}
