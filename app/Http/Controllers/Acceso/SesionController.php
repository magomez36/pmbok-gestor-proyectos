<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\IniciarSesionRequest;
use App\Services\Acceso\AutenticacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Inicio y cierre de sesión (spec 002, historia 1; contracts/rutas-http.md → "Sesión"). */
class SesionController extends Controller
{
    public function __construct(private readonly AutenticacionService $autenticacion) {}

    public function create(): View
    {
        return view('acceso.sesion.iniciar');
    }

    public function store(IniciarSesionRequest $request): RedirectResponse
    {
        $this->autenticacion->iniciarSesion(
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->ip(),
        );

        $request->session()->regenerate();

        return redirect()->intended(url('/'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->autenticacion->cerrarSesion();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('auth.sesion_cerrada'));
    }
}
