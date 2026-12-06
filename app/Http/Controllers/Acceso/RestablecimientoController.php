<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\RestablecerContrasenaRequest;
use App\Services\Acceso\RecuperacionContrasenaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Formulario de nueva contraseña desde el enlace del correo (spec 002, historia 4). */
class RestablecimientoController extends Controller
{
    public function __construct(private readonly RecuperacionContrasenaService $recuperacion) {}

    public function create(Request $request, string $token): View
    {
        return view('acceso.recuperacion.restablecer', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function store(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $this->recuperacion->restablecer(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        $request->session()->regenerate();

        return redirect()->to(url('/'))->with('status', __('passwords.reset'));
    }
}
