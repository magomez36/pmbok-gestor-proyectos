<?php

namespace App\Http\Controllers\Diseno;

use App\Http\Controllers\Controller;
use App\Http\Requests\Diseno\FormularioDeEjemploRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

/**
 * Catálogo vivo del sistema de diseño (docs/sistema-de-diseno.md). Muestra cada componente con datos de ejemplo
 * y sus estados (errores, vacío, paginación, confirmación). No lee ni escribe datos del dominio.
 */
class CatalogoController extends Controller
{
    private const FILAS_DE_EJEMPLO = 95;

    public function index(Request $request): View
    {
        $pagina = max(1, (int) $request->query('page', '1'));
        $filas = collect(range(1, self::FILAS_DE_EJEMPLO))
            ->map(fn (int $n) => ['codigo' => sprintf('R-%03d', $n), 'nombre' => "Riesgo de ejemplo {$n}", 'estado' => ['verde', 'amarillo', 'rojo'][$n % 3]]);

        $paginador = new LengthAwarePaginator(
            $filas->forPage($pagina, 10)->values(),
            $filas->count(),
            10,
            $pagina,
            ['path' => $request->url(), 'fragment' => 'tabla'],
        );

        return view('diseno.catalogo', [
            'paginador' => $paginador->withQueryString(),
            'filtros' => $request->only(['buscar', 'estado', 'desde']),
            'tokens' => $this->valoresDeLosTokens(),
            'fechaDeEjemplo' => CarbonImmutable::parse('2026-12-06 03:30:15', 'UTC'),
        ]);
    }

    /**
     * Valor claro y oscuro de cada token de color, leídos de resources/css/app.css (la única fuente de verdad).
     *
     * @return array<string, array{claro?: string, oscuro?: string}>
     */
    private function valoresDeLosTokens(): array
    {
        preg_match_all('/--(claro|oscuro)-([a-z-]+):\s*(#[0-9a-f]{6});/', (string) file_get_contents(resource_path('css/app.css')), $coincidencias, PREG_SET_ORDER);

        $tokens = [];
        foreach ($coincidencias as [, $modo, $nombre, $valor]) {
            $tokens[$nombre][$modo] = $valor;
        }

        return $tokens;
    }

    public function validar(FormularioDeEjemploRequest $request): RedirectResponse
    {
        return redirect()->to(route('diseno.catalogo').'#formulario')
            ->with('status', 'Ejemplo: el formulario es válido. En una pantalla real aquí se guardarían los datos.');
    }

    public function confirmar(): RedirectResponse
    {
        return redirect()->to(route('diseno.catalogo').'#confirmacion')
            ->with('status', 'Ejemplo: aquí se ejecutaría la acción destructiva. No se ha cambiado nada.');
    }
}
