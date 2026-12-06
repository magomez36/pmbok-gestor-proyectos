<?php

namespace App\Http\Middleware\Acceso;

use App\Models\User;
use App\Services\Acceso\AutenticacionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cierra la sesión de un usuario desactivado en su siguiente petición (spec 002, FR-006; research D-09).
 * Forma parte del grupo de middleware `interno`, detrás de `auth` y `auth.session`.
 */
class AsegurarCuentaActiva
{
    public function __construct(private readonly AutenticacionService $autenticacion) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario instanceof User && ! $usuario->activo) {
            $this->autenticacion->cerrarSesion(AutenticacionService::MOTIVO_CUENTA_DESACTIVADA);
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('auth.desactivada'));
        }

        return $next($request);
    }
}
