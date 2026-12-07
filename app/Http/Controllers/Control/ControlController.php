<?php

namespace App\Http\Controllers\Control;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Services\Control\ReglasControl;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Lo común de las pantallas de Seguimiento y control (spec 008, FR-016, FR-017; research D-11). */
abstract class ControlController extends Controller
{
    public function __construct(protected readonly ReglasControl $reglas) {}

    /** Si se muestran las acciones: es su gerente y el proyecto está abierto. */
    protected function gestiona(Proyecto $proyecto): bool
    {
        return Gate::allows('proyecto.gestionar', $proyecto) && $this->reglas->proyecto($proyecto) === null;
    }

    /** Abre un formulario solo a quien gestiona el proyecto y si está abierto; si no, vuelve a $consulta con el motivo. */
    protected function autorizarFormulario(Proyecto $proyecto, string $consulta): void
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $this->impedir('proyecto', $this->reglas->proyecto($proyecto), $consulta);
    }

    protected function impedir(string $campo, ?string $motivo, string $consulta): void
    {
        if ($motivo !== null) {
            throw ValidationException::withMessages([$campo => $motivo])->redirectTo($consulta);
        }
    }

    /** La solicitud, solo si es del proyecto de la ruta: si no, 404. */
    protected function cambioDe(Proyecto $proyecto, string $id): SolicitudCambio
    {
        return SolicitudCambio::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }
}
