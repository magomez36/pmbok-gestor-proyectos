<?php

namespace App\Http\Requests\Inicio;

use App\Models\Proyecto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Alta y edición de un interesado (spec 004, FR-008; data-model.md → Interesado; contracts/rutas-http.md →
 * "Campos del formulario del interesado"). Poder e interés son opciones de 1 a 5 (D-03, D-14).
 */
class GuardarInteresadoRequest extends FormRequest
{
    /** Valores admitidos en las escalas de poder e interés, como llegan del formulario. */
    public const NIVELES = ['1', '2', '3', '4', '5'];

    public function authorize(): bool
    {
        $proyecto = $this->route('proyecto');
        assert($proyecto instanceof Proyecto);
        Gate::authorize('proyecto.gestionar', $proyecto);

        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'cargo' => ['required', 'string', 'max:150'],
            'organizacion' => ['required', 'string', 'max:150'],
            'correo' => ['nullable', 'string', 'email', 'max:254'],
            'es_interno' => ['required', 'in:0,1'],
            'poder' => ['required', 'in:'.implode(',', self::NIVELES)],
            'interes' => ['required', 'in:'.implode(',', self::NIVELES)],
            'estrategia' => ['required', 'string', 'max:1000'],
            'es_patrocinador' => ['required', 'in:0,1'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'nombre' => 'nombre',
            'cargo' => 'rol o cargo',
            'organizacion' => 'organización',
            'correo' => 'correo',
            'es_interno' => 'interno o externo',
            'poder' => 'poder',
            'interes' => 'interés',
            'estrategia' => 'estrategia de involucramiento',
            'es_patrocinador' => 'es el sponsor',
        ];
    }

    /**
     * Datos listos para InteresadosService, con sus tipos.
     *
     * @return array{nombre: string, cargo: string, organizacion: string, correo: string|null, es_interno: bool, poder: int, interes: int, estrategia: string, es_patrocinador: bool}
     */
    public function datosValidados(): array
    {
        $correo = $this->validated('correo');

        return [
            'nombre' => (string) $this->validated('nombre'),
            'cargo' => (string) $this->validated('cargo'),
            'organizacion' => (string) $this->validated('organizacion'),
            'correo' => is_string($correo) && $correo !== '' ? $correo : null,
            'es_interno' => $this->validated('es_interno') === '1',
            'poder' => (int) $this->validated('poder'),
            'interes' => (int) $this->validated('interes'),
            'estrategia' => (string) $this->validated('estrategia'),
            'es_patrocinador' => $this->validated('es_patrocinador') === '1',
        ];
    }
}
