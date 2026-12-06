<?php

namespace App\Http\Controllers\Acceso;

use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\FiltrarAuditoriaRequest;
use App\Models\RegistroAuditoria;
use App\Services\Acceso\Auditoria\ConsultaAuditoria;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Consulta de la bitácora de auditoría (spec 002, historia 5). Solo lectura: no hay rutas de edición. */
class AuditoriaController extends Controller
{
    public function __construct(private readonly ConsultaAuditoria $consulta) {}

    public function index(FiltrarAuditoriaRequest $request): View
    {
        return view('acceso.auditoria.index', [
            'registros' => $this->consulta->buscar($request->filtros()),
            'opciones' => $this->consulta->opcionesDeFiltro(),
            'filtros' => $request->safe()->only(['persona', 'accion', 'tipo', 'desde', 'hasta']),
        ]);
    }

    public function show(RegistroAuditoria $registro): View
    {
        Gate::authorize('view', $registro);

        return view('acceso.auditoria.detalle', ['registro' => $registro]);
    }
}
