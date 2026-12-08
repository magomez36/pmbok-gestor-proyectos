<?php

namespace App\Http\Controllers\Cmi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cmi\RegistrarSatisfaccionRequest;
use App\Models\Proyecto;
use App\Services\Cmi\SatisfaccionService;
use App\Services\Control\ReglasControl;
use App\Support\Fechas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Registro de la satisfacción del sponsor (spec 010, historia 1). */
class SatisfaccionController extends Controller
{
    public function create(Proyecto $proyecto, ReglasControl $reglas): View
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $impedimento = $reglas->proyecto($proyecto);
        if ($impedimento !== null) {
            throw ValidationException::withMessages(['proyecto' => $impedimento])->redirectTo(route('cmi.proyecto', $proyecto));
        }

        return view('cmi.satisfaccion', ['proyecto' => $proyecto, 'hoy' => Fechas::ahora()->toDateString()]);
    }

    public function store(RegistrarSatisfaccionRequest $request, Proyecto $proyecto, SatisfaccionService $satisfaccion): RedirectResponse
    {
        $satisfaccion->registrar($proyecto, $request->valor(), $request->fecha(), $request->nota());

        return redirect()->route('cmi.proyecto', $proyecto)->with('status', 'Satisfacción del sponsor registrada.');
    }
}
