<?php

namespace App\Http\Controllers\Cmi;

use App\Http\Controllers\Controller;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\FichaCmi;
use App\Services\Portafolio\ResumenPortafolio;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Cuadro de mando del portafolio (Superadmin) o de sus proyectos (gerente) (spec 005, historias 2 y 3; spec 010, historia 2). */
class CuadroGeneralController extends Controller
{
    private const POR_PAGINA = 20;

    public function __invoke(Request $request, CuadroDeMando $cuadro, ResumenPortafolio $portafolio): View
    {
        Gate::authorize('viewAny', Proyecto::class);
        $usuario = $request->user();
        assert($usuario instanceof User);

        $resumen = $cuadro->para($usuario);
        $pagina = $this->paginar($resumen->ranking);

        return view('cmi.general', [
            'resumen' => $resumen,
            'pagina' => $pagina,
            'obligatorios' => $portafolio->obligatoriosDe(array_map(fn (FichaCmi $f) => $f->proyecto, $pagina->items())),
            'esSuperadmin' => $usuario->esSuperadmin(),
        ]);
    }

    /**
     * La salud se calcula, así que ya están todas las fichas en memoria (research D-14). Una página
     * posterior a la última lleva a la última.
     *
     * @param  list<FichaCmi>  $fichas
     * @return LengthAwarePaginator<int, FichaCmi>
     */
    private function paginar(array $fichas): LengthAwarePaginator
    {
        $ultima = max(1, (int) ceil(count($fichas) / self::POR_PAGINA));
        $actual = min($ultima, LengthAwarePaginator::resolveCurrentPage());

        return new LengthAwarePaginator(
            array_slice($fichas, ($actual - 1) * self::POR_PAGINA, self::POR_PAGINA),
            count($fichas),
            self::POR_PAGINA,
            $actual,
            ['path' => route('cmi.index')],
        );
    }
}
