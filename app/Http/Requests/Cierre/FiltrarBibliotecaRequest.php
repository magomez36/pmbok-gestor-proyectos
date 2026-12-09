<?php

namespace App\Http\Requests\Cierre;

use App\Models\Catalogo;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Services\Control\ValoresDeCatalogo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros de la biblioteca de lecciones (spec 009, FR-015; contracts/rutas-http.md → Formularios). La consultan todas
 * las personas con sesión (grupo `interno`).
 */
class FiltrarBibliotecaRequest extends FormRequest
{
    protected $redirectRoute = 'cierre.biblioteca';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', Rule::in(array_keys(ValoresDeCatalogo::todos(Catalogo::CATEGORIAS_LECCION)))],
            'tipo' => ['nullable', 'in:funciono,mejorar'],
            'fase' => ['nullable', Rule::enum(Fase::class)],
            'dominio' => ['nullable', Rule::enum(DominioDesempeno::class)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['q' => 'búsqueda', 'categoria' => 'categoría', 'tipo' => 'tipo', 'fase' => 'fase', 'dominio' => 'dominio'];
    }

    /** @return array{q?: string|null, categoria?: string|null, tipo?: string|null, fase?: string|null, dominio?: string|null} */
    public function filtros(): array
    {
        return array_filter($this->validated(), fn ($valor) => filled($valor));
    }
}
