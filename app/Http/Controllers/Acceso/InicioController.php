<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso\GestionUsuariosService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pantalla de inicio según el rol (spec 002, historia 6; FR-031; research D-20). */
class InicioController extends Controller
{
    public function __construct(private readonly GestionUsuariosService $gestion) {}

    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        assert($usuario instanceof User);

        if ($usuario->esSuperadmin()) {
            return view('acceso.panel.superadmin', [
                'activosPorRol' => $this->gestion->contarActivosPorRol(),
                'roles' => Rol::cases(),
            ]);
        }

        return view('acceso.panel.gerente');
    }
}
