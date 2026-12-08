<?php

namespace App\Http\Requests\Control;

use App\Models\Catalogo;
use App\Models\Enums\DominioDesempeno;
use App\Services\Control\ValoresDeCatalogo;
use Illuminate\Validation\Rule;

/** Alta y edición de una lección aprendida (spec 008, FR-014). */
class GuardarLeccionRequest extends GestionControlRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'descripcion' => ['required', 'string', 'max:2000'],
            // También las desactivadas: una lección que ya la tenía se puede seguir corrigiendo.
            'categoria' => ['required', Rule::in(array_keys(ValoresDeCatalogo::todos(Catalogo::CATEGORIAS_LECCION)))],
            'es_positiva' => ['required', 'in:0,1'],
            'recomendacion' => ['required', 'string', 'max:2000'],
            'dominios' => ['required', 'array', 'min:1'],
            'dominios.*' => ['string', Rule::enum(DominioDesempeno::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'categoria.required' => 'Elige una categoría.',
            'categoria.in' => 'Elige una categoría.',
            'es_positiva.required' => 'Indica si funcionó o hay que mejorarlo.',
            'es_positiva.in' => 'Indica si funcionó o hay que mejorarlo.',
            'dominios.required' => 'Elige al menos un dominio de desempeño.',
            'dominios.*.enum' => 'Elige dominios de desempeño de la lista.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['titulo' => 'título', 'descripcion' => 'descripción', 'recomendacion' => 'recomendación'];
    }

    /** @return array{titulo: string, descripcion: string, categoria: string, es_positiva: bool, recomendacion: string, dominios: list<string>} */
    public function datos(): array
    {
        return [
            'titulo' => (string) $this->validated('titulo'),
            'descripcion' => (string) $this->validated('descripcion'),
            'categoria' => (string) $this->validated('categoria'),
            'es_positiva' => $this->validated('es_positiva') === '1',
            'recomendacion' => (string) $this->validated('recomendacion'),
            'dominios' => array_values(array_map('strval', (array) $this->validated('dominios'))),
        ];
    }
}
