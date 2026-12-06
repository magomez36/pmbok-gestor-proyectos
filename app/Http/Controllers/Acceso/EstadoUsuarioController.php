<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Acceso\GestionUsuariosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Desactivar (con confirmación) y reactivar usuarios (spec 002, FR-016, FR-017). */
class EstadoUsuarioController extends Controller
{
    public function __construct(private readonly GestionUsuariosService $gestion) {}

    public function confirmar(User $usuario): View
    {
        Gate::authorize('desactivar', $usuario);

        return view('acceso.usuarios.confirmar-desactivacion', ['usuario' => $usuario]);
    }

    public function desactivar(User $usuario): RedirectResponse
    {
        Gate::authorize('desactivar', $usuario);

        $this->gestion->desactivar($usuario);

        return redirect()->route('usuarios.edit', $usuario)->with('status', 'Usuario desactivado. Ya no puede iniciar sesión.');
    }

    public function reactivar(User $usuario): RedirectResponse
    {
        Gate::authorize('reactivar', $usuario);

        $this->gestion->reactivar($usuario);

        return redirect()->route('usuarios.edit', $usuario)->with('status', 'Usuario reactivado.');
    }
}
