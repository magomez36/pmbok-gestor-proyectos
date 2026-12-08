<?php

namespace App\Http\Controllers\Ejecucion;

use App\Models\Catalogo;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Services\Ejecucion\CostosService;
use App\Services\Ejecucion\HorasService;
use App\Services\Ejecucion\ReglasEjecucion;
use App\Services\Ejecucion\ResumenEjecucion;
use Illuminate\View\View;

/** Horas y costos reales del proyecto con sus totales (spec 007, historia 3; FR-014; contracts/rutas-http.md → trabajo). */
class TrabajoController extends ControladorEjecucion
{
    public function __construct(
        ReglasEjecucion $reglas,
        private readonly HorasService $horas,
        private readonly CostosService $costos,
        private readonly ResumenEjecucion $resumen,
    ) {
        parent::__construct($reglas);
    }

    public function __invoke(Proyecto $proyecto): View
    {
        return view('ejecucion.trabajo.index', [
            ...$this->vista($proyecto, ReglasEjecucion::TRABAJO),
            'registros' => $this->horas->listar($proyecto),
            'costos' => $this->costos->listar($proyecto),
            'totales' => $this->resumen->trabajo($proyecto),
            'tareas' => self::tareas($proyecto),
            'miembros' => TareaController::miembros($proyecto),
            'tipos' => self::tipos(),
        ]);
    }

    /** @return array<string, string> id => título de las tareas del proyecto */
    public static function tareas(Proyecto $proyecto): array
    {
        return Tarea::query()->where('proyecto_id', $proyecto->id)->orderBy('titulo')->get()->pluck('titulo', 'id')->all();
    }

    /** @return array<string, string> id => descripción de las partidas del presupuesto */
    public static function partidas(Proyecto $proyecto): array
    {
        return PartidaPresupuesto::query()->where('proyecto_id', $proyecto->id)->orderBy('descripcion')->get()->pluck('descripcion', 'id')->all();
    }

    /** @return array<string, string> clave => nombre del catálogo de tipos de costo (también los inactivos, para mostrar) */
    public static function tipos(bool $soloActivos = false): array
    {
        $catalogo = Catalogo::query()->where('tipo', Catalogo::TIPOS_COSTO)->first();

        return collect($catalogo->valores ?? [])->filter(fn (array $valor) => ! $soloActivos || $valor['activo'])
            ->mapWithKeys(fn (array $valor) => [$valor['clave'] => $valor['nombre']])->all();
    }
}
