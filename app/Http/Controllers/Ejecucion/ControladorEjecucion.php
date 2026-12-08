<?php

namespace App\Http\Controllers\Ejecucion;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Services\Ejecucion\ReglasEjecucion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Base de los controladores de la ejecución (spec 007; research D-06, D-07, D-14).
 *
 * La consulta usa `proyecto.ver` y los cambios `proyecto.gestionar` (Gates de la 002: 404 a otro gerente, 403 al
 * Superadmin). Si el estado del proyecto impide el cambio, se vuelve a la pantalla con el motivo en el campo
 * `ejecucion` en lugar de un error de permisos.
 */
abstract class ControladorEjecucion extends Controller
{
    public function __construct(protected readonly ReglasEjecucion $reglas) {}

    /**
     * Datos comunes de las vistas: si la persona puede cambiar ese grupo y, si no puede por el estado, el motivo.
     *
     * @return array{proyecto: Proyecto, impedimento: string|null, editable: bool}
     */
    protected function vista(Proyecto $proyecto, string $grupo): array
    {
        Gate::authorize('proyecto.ver', $proyecto);
        $impedimento = $this->reglas->impedimento($proyecto, $grupo);

        return [
            'proyecto' => $proyecto,
            'impedimento' => $impedimento,
            'editable' => $impedimento === null && Gate::allows('proyecto.gestionar', $proyecto),
        ];
    }

    /** Autoriza la gestión y, si el estado del proyecto la impide, devuelve la redirección con el motivo. */
    protected function sinPoderGestionar(Proyecto $proyecto, string $grupo, string $ruta): ?RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $impedimento = $this->reglas->impedimento($proyecto, $grupo);

        return $impedimento === null ? null : $this->volver($ruta, [$proyecto], $impedimento);
    }

    /** @param  array<int, mixed>  $parametros */
    protected function volver(string $ruta, array $parametros, string|ValidationException $motivo): RedirectResponse
    {
        $errores = is_string($motivo) ? [ReglasEjecucion::CAMPO => $motivo] : $motivo->errors();

        return redirect()->route($ruta, $parametros)->withErrors($errores)->withInput();
    }

    /**
     * Tras un error del servicio: si lo impide el estado del proyecto, a la pantalla de la lista con el motivo; si es un
     * dato del formulario, de vuelta al formulario con lo escrito y el error junto al campo.
     *
     * @param  array<int, mixed>  $parametros
     */
    protected function trasError(ValidationException $error, string $ruta, array $parametros): RedirectResponse
    {
        if (array_key_exists(ReglasEjecucion::CAMPO, $error->errors())) {
            return $this->volver($ruta, $parametros, $error);
        }

        return back()->withErrors($error->errors())->withInput();
    }
}
