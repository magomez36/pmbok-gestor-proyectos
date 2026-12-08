<?php

namespace App\Http\Requests\Planificacion;

use App\Models\Proyecto;
use App\Services\Inicio\FechasInicio;
use App\Services\Inicio\ListaDeLineas;
use App\Services\Planificacion\Importe;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/**
 * Base de los formularios de la planificación (spec 006; research D-06, D-10, D-11, D-23): solo los envía el gerente
 * asignado (`proyecto.gestionar`: 404 a otro gerente, 403 al Superadmin) y comparten las reglas de importes, listas
 * de una línea por elemento y días del calendario.
 */
abstract class SolicitudPlanificacion extends FormRequest
{
    public const MENSAJE_IMPORTE = 'Escribe un importe en dólares con coma decimal, por ejemplo 25,50.';

    public const MENSAJE_IMPORTE_POSITIVO = 'Escribe un importe mayor que cero en dólares con coma decimal, por ejemplo 1500,00.';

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

    /** Importe en formato español; `$positivo` exige más de cero. */
    protected function reglaImporte(bool $positivo = false): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallo) use ($positivo) {
            $valido = is_string($valor) && Importe::esValido($valor) && (! $positivo || Importe::aCentavos($valor) > 0);

            if (! $valido) {
                $fallo($positivo ? self::MENSAJE_IMPORTE_POSITIVO : self::MENSAJE_IMPORTE);
            }
        };
    }

    /** Lista de hasta `$maximo` elementos, uno por línea, de como mucho `$caracteres` caracteres. */
    protected function reglaLista(string $plural, string $singular, int $maximo, int $caracteres = 500): Closure
    {
        return function (string $atributo, mixed $valor, Closure $fallo) use ($plural, $singular, $maximo, $caracteres) {
            $lineas = ListaDeLineas::desdeTexto(is_string($valor) ? $valor : null);

            if (count($lineas) > $maximo) {
                $fallo("Escribe como mucho {$maximo} {$plural}, uno por línea.");

                return;
            }

            foreach ($lineas as $indice => $linea) {
                if (mb_strlen($linea) > $caracteres) {
                    $fallo("Cada {$singular} puede tener como máximo {$caracteres} caracteres (línea ".($indice + 1).').');

                    return;
                }
            }
        };
    }

    protected function centavos(string $campo): int
    {
        return Importe::aCentavos((string) $this->validated($campo));
    }

    protected function dia(string $campo): ?CarbonImmutable
    {
        $valor = $this->validated($campo);

        return is_string($valor) && $valor !== '' ? FechasInicio::diaDelCalendario($valor) : null;
    }

    protected function textoOpcional(string $campo): ?string
    {
        $valor = $this->validated($campo);

        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }

    /** @return list<string> */
    protected function lineas(string $campo): array
    {
        return ListaDeLineas::desdeTexto((string) $this->validated($campo));
    }
}
