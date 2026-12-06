<?php

namespace App\Http\Requests\Portafolio;

use App\Models\DefinicionEntregable;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de un entregable de fase (spec 003, FR-012, FR-014; data-model.md →
 * definiciones_entregables). La fase solo se elige al crear; `activo` solo al editar.
 */
class GuardarDefinicionEntregableRequest extends FormRequest
{
    public const MENSAJE_DOMINIOS = 'Elige al menos un dominio de desempeño.';

    public function authorize(): bool
    {
        $definicion = $this->route('definicion');
        $definicion instanceof DefinicionEntregable
            ? Gate::authorize('update', $definicion)
            : Gate::authorize('create', DefinicionEntregable::class);

        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre' => trim($this->string('nombre')->value()),
            'descripcion' => trim($this->string('descripcion')->value()),
            'orden' => trim($this->string('orden')->value()) === '' ? null : trim($this->string('orden')->value()),
        ]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $alCrear = ! $this->route('definicion') instanceof DefinicionEntregable;

        return [
            ...($alCrear ? ['fase' => ['required', Rule::enum(Fase::class)]] : ['activo' => ['required', Rule::in(['1', '0'])]]),
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['required', 'string', 'max:1000'],
            'dominios' => ['required', 'array', 'min:1'],
            'dominios.*' => ['string', Rule::enum(DominioDesempeno::class)],
            'obligatorio' => ['required', Rule::in(['1', '0'])],
            'orden' => [$alCrear ? 'nullable' : 'required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fase.required' => 'Elige la fase del entregable.',
            'fase.enum' => 'Elige la fase del entregable.',
            'dominios.required' => self::MENSAJE_DOMINIOS,
            'dominios.min' => self::MENSAJE_DOMINIOS,
            'dominios.array' => self::MENSAJE_DOMINIOS,
            'dominios.*.enum' => 'Elige dominios de desempeño de la lista.',
            'obligatorio.required' => 'Indica si el entregable es obligatorio para avanzar.',
            'obligatorio.in' => 'Indica si el entregable es obligatorio para avanzar.',
            'activo.required' => 'Indica si el entregable está activo.',
            'activo.in' => 'Indica si el entregable está activo.',
            'orden.integer' => 'El orden debe ser un número entero.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['nombre' => 'nombre', 'descripcion' => 'descripción', 'orden' => 'orden'];
    }

    /**
     * @return array{nombre: string, descripcion: string, dominios: list<string>, obligatorio: bool, orden: int|null, fase?: string, activo?: bool}
     */
    public function datos(): array
    {
        $validados = $this->validated();
        $datos = [
            'nombre' => (string) $validados['nombre'],
            'descripcion' => (string) $validados['descripcion'],
            'dominios' => array_values(array_map('strval', (array) $validados['dominios'])),
            'obligatorio' => $validados['obligatorio'] === '1',
            'orden' => isset($validados['orden']) ? (int) $validados['orden'] : null,
        ];

        if (isset($validados['fase'])) {
            $datos['fase'] = (string) $validados['fase'];
        }
        if (isset($validados['activo'])) {
            $datos['activo'] = $validados['activo'] === '1';
        }

        return $datos;
    }
}
