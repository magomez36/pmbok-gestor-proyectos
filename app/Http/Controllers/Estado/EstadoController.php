<?php

namespace App\Http\Controllers\Estado;

use App\Http\Controllers\Controller;
use App\Services\Estado\EstadoSistemaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Página de estado del sistema (spec 001, contracts/estado-http.md).
 * Controlador delgado: la lógica está en EstadoSistemaService.
 */
class EstadoController extends Controller
{
    public function __construct(private readonly EstadoSistemaService $servicio) {}

    public function index(): Response
    {
        $estado = $this->servicio->comprobar();

        return response()->view('estado.index', [
            'estado' => $estado,
            'zonaHoraria' => (string) config('app.display_timezone'),
        ], $estado->codigoHttp());
    }

    public function json(): JsonResponse
    {
        $estado = $this->servicio->comprobar();

        return response()->json($estado->toArray(), $estado->codigoHttp());
    }
}
