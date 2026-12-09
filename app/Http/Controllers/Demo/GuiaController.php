<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Http\Requests\Demo\VerGuiaRequest;
use App\Models\User;
use App\Services\Demo\GuiaDeUso;
use Illuminate\View\View;

/** Guía breve de uso por rol (spec 012, historia 2; contracts/rutas-http.md → demo.guia). */
class GuiaController extends Controller
{
    public function __invoke(VerGuiaRequest $request, GuiaDeUso $guia): View
    {
        $usuario = $request->user();
        assert($usuario instanceof User);
        $rol = $request->rol() ?? $guia->rolDe($usuario);

        return view('demo.guia', [
            'rol' => $rol,
            'propio' => $rol === $guia->rolDe($usuario),
            'secciones' => $guia->secciones($rol),
            'recorrido' => $guia->recorrido($usuario),
            'usuario' => $usuario,
        ]);
    }
}
