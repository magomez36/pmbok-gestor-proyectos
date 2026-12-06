<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\ActualizarUsuarioRequest;
use App\Http\Requests\Acceso\CrearUsuarioRequest;
use App\Http\Requests\Acceso\FiltrarUsuariosRequest;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso\GestionUsuariosService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Listado, alta y edición de usuarios (spec 002, historia 3; contracts/rutas-http.md → "Usuarios"). */
class UsuarioController extends Controller
{
    public function __construct(private readonly GestionUsuariosService $gestion) {}

    public function index(FiltrarUsuariosRequest $request): View
    {
        return view('acceso.usuarios.index', [
            'usuarios' => $this->gestion->listar($request->filtros()),
            'filtros' => $request->filtros(),
            'roles' => Rol::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('acceso.usuarios.crear', ['roles' => Rol::cases()]);
    }

    public function store(CrearUsuarioRequest $request): RedirectResponse
    {
        $this->gestion->crear($request->datos());

        return redirect()->route('usuarios.index')
            ->with('status', 'Usuario creado. Le hemos enviado un correo para que establezca su contraseña.');
    }

    public function edit(User $usuario): View
    {
        Gate::authorize('update', $usuario);

        return view('acceso.usuarios.editar', ['usuario' => $usuario, 'roles' => Rol::cases()]);
    }

    public function update(ActualizarUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $datos = $request->datos();

        if ($datos['rol'] !== $usuario->rol->value) {
            Gate::authorize('cambiarRol', $usuario);
        }

        $this->gestion->actualizar($usuario, $datos);

        return redirect()->route('usuarios.index')->with('status', 'Usuario actualizado.');
    }
}
