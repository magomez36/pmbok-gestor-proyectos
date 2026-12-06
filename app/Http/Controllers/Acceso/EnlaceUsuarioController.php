<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Acceso\GestionUsuariosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Reenvío del enlace para establecer la contraseña (spec 002, FR-015). */
class EnlaceUsuarioController extends Controller
{
    public function __construct(private readonly GestionUsuariosService $gestion) {}

    public function __invoke(User $usuario): RedirectResponse
    {
        Gate::authorize('reenviarEnlace', $usuario);

        $this->gestion->reenviarEnlace($usuario);

        return redirect()->route('usuarios.edit', $usuario)->with('status', "Enlace enviado a {$usuario->email}.");
    }
}
