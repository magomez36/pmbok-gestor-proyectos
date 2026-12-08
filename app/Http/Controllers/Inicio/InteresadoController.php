<?php

namespace App\Http\Controllers\Inicio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inicio\GuardarInteresadoRequest;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Services\Inicio\InteresadosService;
use App\Services\Inicio\MatrizPoderInteres;
use App\Services\Inicio\ReglasInicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Registro de interesados y matriz de poder e interés (spec 004, historias 3 y 4; FR-008 a FR-016;
 * contracts/rutas-http.md → "Interesados"). La consulta usa `proyecto.ver` y los cambios
 * `proyecto.gestionar` (research D-06). Un interesado de otro proyecto responde 404.
 */
class InteresadoController extends Controller
{
    public function __construct(
        private readonly InteresadosService $interesados,
        private readonly ReglasInicio $reglas,
    ) {}

    public function index(Proyecto $proyecto): View
    {
        Gate::authorize('proyecto.ver', $proyecto);
        $todos = $this->interesados->todos($proyecto);

        return view('inicio.interesados.index', [
            'proyecto' => $proyecto,
            'interesados' => $this->interesados->listar($proyecto),
            'matriz' => MatrizPoderInteres::agrupar($todos),
            'total' => $todos->count(),
            'hayPatrocinador' => $todos->contains('es_patrocinador', true),
            'impedimento' => $this->reglas->impedimentoParaInteresados($proyecto),
        ]);
    }

    public function create(Proyecto $proyecto): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);

        if (($impedimento = $this->reglas->impedimentoParaInteresados($proyecto)) !== null) {
            return $this->alRegistro($proyecto, $impedimento);
        }

        return view('inicio.interesados.crear', ['proyecto' => $proyecto]);
    }

    public function store(GuardarInteresadoRequest $request, Proyecto $proyecto): RedirectResponse
    {
        try {
            $this->interesados->crear($proyecto, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->alRegistro($proyecto, $error);
        }

        return redirect()->route('inicio.interesados.index', $proyecto)->with('status', 'Interesado registrado.');
    }

    public function show(Proyecto $proyecto, string $interesado): View
    {
        Gate::authorize('proyecto.ver', $proyecto);
        $registro = $this->delProyecto($proyecto, $interesado);

        return view('inicio.interesados.show', [
            'proyecto' => $proyecto,
            'interesado' => $registro,
            'impedimento' => $this->reglas->impedimentoParaInteresados($proyecto),
        ]);
    }

    public function edit(Proyecto $proyecto, string $interesado): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $interesado);

        if (($impedimento = $this->reglas->impedimentoParaInteresados($proyecto)) !== null) {
            return $this->aLaFicha($proyecto, $registro, $impedimento);
        }

        return view('inicio.interesados.editar', ['proyecto' => $proyecto, 'interesado' => $registro]);
    }

    public function update(GuardarInteresadoRequest $request, Proyecto $proyecto, string $interesado): RedirectResponse
    {
        $registro = $this->delProyecto($proyecto, $interesado);

        try {
            $this->interesados->actualizar($registro, $request->datosValidados());
        } catch (ValidationException $error) {
            return $this->aLaFicha($proyecto, $registro, $error);
        }

        return redirect()->route('inicio.interesados.show', [$proyecto, $registro->id])->with('status', 'Interesado actualizado.');
    }

    public function confirmarEliminacion(Proyecto $proyecto, string $interesado): View|RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $interesado);

        $impedimento = $this->reglas->impedimentoParaInteresados($proyecto) ?? $this->interesados->impedimentoParaEliminar($registro);
        if ($impedimento !== null) {
            return $this->aLaFicha($proyecto, $registro, $impedimento);
        }

        return view('inicio.interesados.confirmar-eliminacion', ['proyecto' => $proyecto, 'interesado' => $registro]);
    }

    public function destroy(Proyecto $proyecto, string $interesado): RedirectResponse
    {
        Gate::authorize('proyecto.gestionar', $proyecto);
        $registro = $this->delProyecto($proyecto, $interesado);

        try {
            $quedan = $this->interesados->eliminar($registro);
        } catch (ValidationException $error) {
            return $this->aLaFicha($proyecto, $registro, $error);
        }

        $aviso = $quedan === 0 ? 'Interesado eliminado. El registro de interesados vuelve a estar pendiente.' : 'Interesado eliminado.';

        return redirect()->route('inicio.interesados.index', $proyecto)->with('status', $aviso);
    }

    /** El interesado, solo si es del proyecto de la ruta: si no, 404 (aislamiento, FR-016). */
    private function delProyecto(Proyecto $proyecto, string $id): Interesado
    {
        return Interesado::query()->where('proyecto_id', $proyecto->id)->findOrFail($id);
    }

    private function alRegistro(Proyecto $proyecto, string|ValidationException $motivo): RedirectResponse
    {
        return redirect()->route('inicio.interesados.index', $proyecto)->withErrors(self::errores($motivo));
    }

    private function aLaFicha(Proyecto $proyecto, Interesado $interesado, string|ValidationException $motivo): RedirectResponse
    {
        return redirect()->route('inicio.interesados.show', [$proyecto, $interesado->id])->withErrors(self::errores($motivo));
    }

    /** @return array<string, mixed> */
    private static function errores(string|ValidationException $motivo): array
    {
        return is_string($motivo) ? ['interesado' => $motivo] : $motivo->errors();
    }
}
