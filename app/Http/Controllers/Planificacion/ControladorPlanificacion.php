<?php

namespace App\Http\Controllers\Planificacion;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Services\Planificacion\ReglasPlanificacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Base de los controladores de la planificación (spec 006; research D-06, D-07, D-17).
 *
 * La consulta usa `proyecto.ver` y los cambios `proyecto.gestionar` (Gates de la 002: 404 a otro gerente, 403 al
 * Superadmin). Si el estado del proyecto impide el cambio, se vuelve a la pantalla con el motivo en el campo
 * `planificacion` en lugar de un error de permisos.
 */
abstract class ControladorPlanificacion extends Controller
{
    public function __construct(protected readonly ReglasPlanificacion $reglas) {}

    /**
     * Datos comunes de las vistas: si la persona puede cambiar ese grupo y, si no puede por el estado, el motivo.
     *
     * @return array{proyecto: Proyecto, impedimento: string|null, editable: bool, aprobada: bool}
     */
    protected function vista(Proyecto $proyecto, string $grupo): array
    {
        Gate::authorize('proyecto.ver', $proyecto);
        $impedimento = $this->reglas->impedimento($proyecto, $grupo);

        return [
            'proyecto' => $proyecto,
            'impedimento' => $impedimento,
            'editable' => $impedimento === null && Gate::allows('proyecto.gestionar', $proyecto),
            'aprobada' => $this->reglas->estaAprobada($proyecto),
        ];
    }

    /** Autoriza la gestión y, si el estado del proyecto la impide, devuelve la redirección con el motivo. */
    protected function sinPoderGestionar(Proyecto $proyecto, string $grupo, string $ruta): ?RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $impedimento = $this->reglas->impedimento($proyecto, $grupo);

        return $impedimento === null ? null : $this->volver($ruta, [$proyecto], $impedimento);
    }

    /**
     * @param  array<int, mixed>  $parametros
     */
    protected function volver(string $ruta, array $parametros, string|ValidationException $motivo): RedirectResponse
    {
        $errores = is_string($motivo) ? [ReglasPlanificacion::CAMPO => $motivo] : $motivo->errors();

        return redirect()->route($ruta, $parametros)->withErrors($errores)->withInput();
    }

    /**
     * Tras un error del servicio: si lo impide el estado del proyecto, a la pantalla de la lista con el motivo; si es
     * un dato del formulario (un código repetido, una dependencia que no se respeta), de vuelta al formulario con lo
     * escrito y el error junto al campo.
     *
     * @param  array<int, mixed>  $parametros
     */
    protected function trasError(ValidationException $error, string $ruta, array $parametros): RedirectResponse
    {
        if (array_key_exists(ReglasPlanificacion::CAMPO, $error->errors())) {
            return $this->volver($ruta, $parametros, $error);
        }

        return back()->withErrors($error->errors())->withInput();
    }
}
