<?php

namespace App\Http\Controllers\Cierre;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Services\Cierre\ReglasCierre;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Base de los controladores del cierre de un proyecto (spec 009; research D-06).
 *
 * La consulta usa `proyecto.ver` y los cambios `proyecto.gestionar` (Gates de la 002: 404 a otro gerente, 403 al
 * Superadmin). Si el estado del proyecto impide el cambio, o una regla del cierre no se cumple, se vuelve a la pantalla
 * de consulta con el motivo en el campo `cierre` en lugar de un error de permisos.
 */
abstract class ControladorCierre extends Controller
{
    public function __construct(protected readonly ReglasCierre $reglas) {}

    /**
     * Datos comunes de las vistas: si la persona puede cambiar el cierre y, si no puede por el estado, el motivo.
     *
     * @return array{proyecto: Proyecto, impedimento: string|null, editable: bool}
     */
    protected function vista(Proyecto $proyecto): array
    {
        Gate::authorize('proyecto.ver', $proyecto);
        $impedimento = $this->reglas->impedimento($proyecto);

        return [
            'proyecto' => $proyecto,
            'impedimento' => $impedimento,
            'editable' => $impedimento === null && Gate::allows('proyecto.gestionar', $proyecto),
        ];
    }

    /** Autoriza la gestión y, si el estado del proyecto la impide, devuelve la redirección con el motivo. */
    protected function sinPoderGestionar(Proyecto $proyecto, string $ruta): ?RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $impedimento = $this->reglas->impedimento($proyecto);

        return $impedimento === null ? null : $this->volver($ruta, $proyecto, $impedimento);
    }

    protected function volver(string $ruta, Proyecto $proyecto, string|ValidationException $motivo): RedirectResponse
    {
        $errores = is_string($motivo) ? [ReglasCierre::CAMPO => $motivo] : $motivo->errors();

        return redirect()->route($ruta, $proyecto)->withErrors($errores)->withInput();
    }

    /**
     * Tras un error del servicio: si lo impide una regla del cierre, a la pantalla de consulta con el motivo; si es un
     * dato del formulario, de vuelta al formulario con lo escrito y el error junto al campo.
     */
    protected function trasError(ValidationException $error, string $ruta, Proyecto $proyecto): RedirectResponse
    {
        if (array_key_exists(ReglasCierre::CAMPO, $error->errors())) {
            return $this->volver($ruta, $proyecto, $error);
        }

        return back()->withErrors($error->errors())->withInput();
    }
}
