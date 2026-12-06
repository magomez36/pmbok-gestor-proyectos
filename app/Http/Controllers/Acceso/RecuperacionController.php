<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\SolicitarEnlaceRequest;
use App\Services\Acceso\RecuperacionContrasenaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Petición del enlace de recuperación (spec 002, historia 4). */
class RecuperacionController extends Controller
{
    public function __construct(private readonly RecuperacionContrasenaService $recuperacion) {}

    public function create(): View
    {
        return view('acceso.recuperacion.solicitar');
    }

    public function store(SolicitarEnlaceRequest $request): RedirectResponse
    {
        $aviso = $this->recuperacion->solicitarEnlace($request->string('email')->toString());

        return back()->with('status', __($aviso));
    }
}
