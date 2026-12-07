<?php

namespace App\Http\Requests\Inicio;

use App\Models\Proyecto;
use App\Services\Inicio\ImporteEnTexto;
use App\Services\Inicio\ListaDeLineas;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Alta y edición del acta de constitución (spec 004, FR-001; research D-10, D-12; data-model.md →
 * ActaConstitucion.objetivo, .justificacion, .alcance_alto_nivel, .presupuesto_preliminar_centavos,
 * .fecha_inicio_preliminar, .fecha_fin_preliminar, .patrocinador, .supuestos y .restricciones).
 */
class GuardarActaRequest extends FormRequest
{
    public const MAXIMO_ELEMENTOS_LISTA = 20;

    public const MAXIMO_CARACTERES_ELEMENTO = 500;

    public const MENSAJE_PRESUPUESTO = 'Escribe un importe mayor que cero y de hasta 1.000.000.000,00, con coma para los decimales: 45000,50.';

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
            'objetivo' => ['required', 'string', 'max:2000'],
            'justificacion' => ['required', 'string', 'max:2000'],
            'alcance_alto_nivel' => ['required', 'string', 'max:4000'],
            'presupuesto' => ['required', 'string', function (string $atributo, mixed $valor, Closure $fallo) {
                if (! is_string($valor) || ! ImporteEnTexto::esValido($valor)) {
                    $fallo(self::MENSAJE_PRESUPUESTO);
                }
            }],
            'fecha_inicio_preliminar' => ['required', 'date_format:Y-m-d'],
            'fecha_fin_preliminar' => ['required', 'date_format:Y-m-d', 'after:fecha_inicio_preliminar'],
            'patrocinador_nombre' => ['required', 'string', 'max:150'],
            'patrocinador_cargo' => ['required', 'string', 'max:150'],
            'patrocinador_correo' => ['nullable', 'string', 'email', 'max:254'],
            'supuestos' => ['required', 'string', $this->lista('supuestos', 'supuesto')],
            'restricciones' => ['required', 'string', $this->lista('restricciones', 'restricción')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fecha_inicio_preliminar.date_format' => 'La fecha preliminar de inicio debe tener el formato AAAA-MM-DD.',
            'fecha_fin_preliminar.date_format' => 'La fecha preliminar de fin debe tener el formato AAAA-MM-DD.',
            'fecha_fin_preliminar.after' => 'La fecha preliminar de fin debe ser posterior a la de inicio.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'objetivo' => 'objetivo',
            'justificacion' => 'justificación de negocio',
            'alcance_alto_nivel' => 'alcance de alto nivel',
            'presupuesto' => 'presupuesto preliminar',
            'fecha_inicio_preliminar' => 'fecha preliminar de inicio',
            'fecha_fin_preliminar' => 'fecha preliminar de fin',
            'patrocinador_nombre' => 'nombre del sponsor',
            'patrocinador_cargo' => 'cargo del sponsor',
            'patrocinador_correo' => 'correo del sponsor',
            'supuestos' => 'supuestos',
            'restricciones' => 'restricciones',
        ];
    }

    /**
     * Datos listos para ActaConstitucionService: presupuesto en centavos y listas.
     *
     * @return array{objetivo: string, justificacion: string, alcance_alto_nivel: string, presupuesto_preliminar_centavos: int, fecha_inicio_preliminar: string, fecha_fin_preliminar: string, patrocinador: array{nombre: string, cargo: string, correo: string|null}, supuestos: list<string>, restricciones: list<string>}
     */
    public function datosValidados(): array
    {
        $correo = $this->validated('patrocinador_correo');

        return [
            'objetivo' => (string) $this->validated('objetivo'),
            'justificacion' => (string) $this->validated('justificacion'),
            'alcance_alto_nivel' => (string) $this->validated('alcance_alto_nivel'),
            'presupuesto_preliminar_centavos' => ImporteEnTexto::aCentavos((string) $this->validated('presupuesto')),
            'fecha_inicio_preliminar' => (string) $this->validated('fecha_inicio_preliminar'),
            'fecha_fin_preliminar' => (string) $this->validated('fecha_fin_preliminar'),
            'patrocinador' => [
                'nombre' => (string) $this->validated('patrocinador_nombre'),
                'cargo' => (string) $this->validated('patrocinador_cargo'),
                'correo' => is_string($correo) && $correo !== '' ? $correo : null,
            ],
            'supuestos' => ListaDeLineas::desdeTexto((string) $this->validated('supuestos')),
            'restricciones' => ListaDeLineas::desdeTexto((string) $this->validated('restricciones')),
        ];
    }

    /** Regla de una lista escrita un elemento por línea (D-12). */
    private function lista(string $plural, string $singular): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallo) use ($plural, $singular) {
            $lineas = ListaDeLineas::desdeTexto(is_string($valor) ? $valor : null);

            if ($lineas === []) {
                $fallo("El campo {$plural} es obligatorio.");

                return;
            }

            if (count($lineas) > self::MAXIMO_ELEMENTOS_LISTA) {
                $fallo('Escribe entre 1 y '.self::MAXIMO_ELEMENTOS_LISTA." {$plural}, uno por línea.");

                return;
            }

            foreach ($lineas as $indice => $linea) {
                if (mb_strlen($linea) > self::MAXIMO_CARACTERES_ELEMENTO) {
                    $fallo("Cada {$singular} puede tener como máximo ".self::MAXIMO_CARACTERES_ELEMENTO.' caracteres (línea '.($indice + 1).').');

                    return;
                }
            }
        };
    }
}
