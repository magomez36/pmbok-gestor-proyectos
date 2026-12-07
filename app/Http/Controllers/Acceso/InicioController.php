<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso\GestionUsuariosService;
use App\Services\Portafolio\ResumenPortafolio;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantalla de inicio según el rol (spec 002, historia 6; FR-031; research D-20). La spec 003 añade el
 * resumen del portafolio (FR-025, FR-026; research D-19 de la 003).
 */
class InicioController extends Controller
{
    public function __construct(
        private readonly GestionUsuariosService $gestion,
        private readonly ResumenPortafolio $portafolio,
    ) {}

    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        assert($usuario instanceof User);

        if ($usuario->esSuperadmin()) {
            return view('acceso.panel.superadmin', [
                'activosPorRol' => $this->gestion->contarActivosPorRol(),
                'roles' => Rol::cases(),
                'porFase' => $this->portafolio->proyectosPorFase(),
                'cerrados' => $this->portafolio->cerrados(),
                'recientes' => $this->portafolio->cambiosRecientes(),
            ]);
        }

        return view('acceso.panel.gerente', ['misProyectos' => $this->portafolio->proyectosDe($usuario)]);
    }
}
