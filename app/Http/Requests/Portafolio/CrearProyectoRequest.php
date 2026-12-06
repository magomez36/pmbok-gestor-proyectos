<?php

namespace App\Http\Requests\Portafolio;

use App\Models\Proyecto;
use App\Models\Rol;
use App\Models\User;
use App\Services\Portafolio\GestionProyectosService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Alta de proyecto (spec 003, FR-001; data-model.md → proyectos.codigo, nombre, descripcion y gerente_id).
 */
class CrearProyectoRequest extends FormRequest
{
    public const MENSAJE_CODIGO = 'El código debe tener de 3 a 20 caracteres: letras sin tildes, números y guiones.';

    /** Con Gate::authorize la denegación conserva su código (403/404) y su mensaje, y queda en la bitácora. */
    public function authorize(): bool
    {
        Gate::authorize('create', Proyecto::class);

        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'codigo' => ['required', 'string', 'regex:'.Proyecto::PATRON_CODIGO, Rule::unique(Proyecto::class, 'codigo')],
            ...$this->reglasComunes(),
            'gerente_id' => ['bail', 'required', 'string', $this->gerenteActivo()],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function reglasComunes(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** El gerente es un gerente de proyecto activo (FR-001, FR-003). */
    protected function gerenteActivo(?string $sePermite = null): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallar) use ($sePermite) {
            if ($sePermite !== null && $valor === $sePermite) {
                return;
            }

            $existe = is_string($valor)
                && User::query()->whereKey($valor)->where('rol', Rol::Administrador->value)->where('activo', true)->exists();

            if (! $existe) {
                $fallar(GestionProyectosService::MENSAJE_GERENTE);
            }
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'codigo.regex' => self::MENSAJE_CODIGO,
            'codigo.unique' => 'Ya existe un proyecto con el código :input.',
            'gerente_id.required' => GestionProyectosService::MENSAJE_GERENTE,
            'gerente_id.string' => GestionProyectosService::MENSAJE_GERENTE,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'codigo' => 'código',
            'nombre' => 'nombre',
            'descripcion' => 'descripción',
            'gerente_id' => 'gerente',
            'estado' => 'estado',
        ];
    }

    /** El código se valida normalizado: la unicidad no distingue mayúsculas (FR-001). */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('codigo'))) {
            $this->merge(['codigo' => Proyecto::normalizarCodigo($this->input('codigo'))]);
        }

        foreach (['nombre', 'descripcion'] as $campo) {
            if (is_string($this->input($campo))) {
                $this->merge([$campo => trim($this->input($campo))]);
            }
        }
    }

    /**
     * @return array{codigo: string, nombre: string, descripcion: string|null, gerente_id: string}
     */
    public function datos(): array
    {
        return [
            'codigo' => $this->string('codigo')->value(),
            'nombre' => $this->string('nombre')->value(),
            'descripcion' => $this->filled('descripcion') ? $this->string('descripcion')->value() : null,
            'gerente_id' => $this->string('gerente_id')->value(),
        ];
    }
}
