<?php

namespace App\Services\Portafolio;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use App\Services\Portafolio\Fases\MotorFases;
use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * Datos del portafolio para la portada y el listado (spec 003, FR-005, FR-025, FR-026; research D-19,
 * D-27): proyectos por fase, cambios de fase recientes, proyectos de un gerente con qué les falta y el
 * avance de los entregables obligatorios de una página de proyectos.
 */
class ResumenPortafolio
{
    public const RECIENTES = 5;

    /** Proyectos del gerente que se muestran en su portada. */
    public const PROYECTOS_DEL_GERENTE = 10;

    public function __construct(
        private readonly MotorFases $motor,
        private readonly AccesoProyectos $acceso,
    ) {}

    /**
     * Proyectos abiertos (en curso o en pausa) en cada fase, en el orden del ciclo de vida.
     *
     * @return array<string, int>
     */
    public function proyectosPorFase(): array
    {
        $conteo = [];
        foreach (Fase::enOrden() as $fase) {
            $conteo[$fase->value] = Proyecto::query()->where('fase', $fase->value)
                ->where('estado', '!=', EstadoProyecto::Cerrado->value)->count();
        }

        return $conteo;
    }

    public function cerrados(): int
    {
        return Proyecto::query()->where('estado', EstadoProyecto::Cerrado->value)->count();
    }

    /**
     * Los proyectos con el cambio de fase más reciente (alta, avance, retroceso o cierre), con su
     * gerente. El cierre no cambia `fase_iniciada_en`, así que los cerrados se buscan aparte por
     * `cerrado_en` y se mezclan.
     *
     * @return Collection<int, Proyecto>
     */
    public function cambiosRecientes(int $cuantos = self::RECIENTES): Collection
    {
        $porFase = Proyecto::query()->with('gerente')->orderByDesc('fase_iniciada_en')->limit($cuantos)->get();
        $cerrados = Proyecto::query()->with('gerente')->where('estado', EstadoProyecto::Cerrado->value)
            ->orderByDesc('cerrado_en')->limit($cuantos)->get();

        return $porFase->concat($cerrados)->unique(fn (Proyecto $p) => $p->id)
            ->sortByDesc(fn (Proyecto $p) => self::ultimoCambio($p)->getTimestamp())
            ->take($cuantos)->values();
    }

    /** Fecha del último cambio de fase del proyecto: su cierre o el inicio de la fase actual. */
    public static function ultimoCambio(Proyecto $proyecto): CarbonImmutable
    {
        return CarbonImmutable::instance($proyecto->cerrado_en ?? $proyecto->fase_iniciada_en);
    }

    /**
     * Proyectos del gerente con el resumen de qué les falta (FR-026).
     *
     * @return list<array{proyecto: Proyecto, resumen: string}>
     */
    public function proyectosDe(User $gerente): array
    {
        $proyectos = $this->acceso->limitarConsulta(Proyecto::query(), $gerente)
            ->orderBy('nombre')->limit(self::PROYECTOS_DEL_GERENTE)->get();

        return $proyectos->map(fn (Proyecto $p) => ['proyecto' => $p, 'resumen' => $this->motor->estado($p)->resumen])->values()->all();
    }

    /**
     * Entregables obligatorios completos y totales de la fase actual de cada proyecto, con dos
     * consultas para toda la página (research D-27). Los proyectos cerrados no aparecen.
     *
     * @param  iterable<Proyecto>  $proyectos
     * @return array<string, array{completos: int, total: int}>
     */
    public function obligatoriosDe(iterable $proyectos): array
    {
        $abiertos = collect($proyectos)->reject(fn (Proyecto $p) => $p->estaCerrado());
        if ($abiertos->isEmpty()) {
            return [];
        }

        $clavesPorFase = DefinicionEntregable::query()->where('activo', true)->where('obligatorio', true)->get(['clave', 'fase'])
            ->groupBy(fn (DefinicionEntregable $d) => $d->fase->value)
            ->map(fn ($definiciones) => $definiciones->pluck('clave')->all());

        $completos = EntregableProyecto::query()->whereIn('proyecto_id', $abiertos->map(fn (Proyecto $p) => $p->id)->values()->all())
            ->where('completado', true)->get(['proyecto_id', 'clave'])
            ->groupBy('proyecto_id')
            ->map(fn ($registros) => $registros->pluck('clave')->all());

        $resultado = [];
        foreach ($abiertos as $proyecto) {
            $claves = $clavesPorFase->get($proyecto->fase->value, []);
            $resultado[$proyecto->id] = [
                'completos' => count(array_intersect($claves, $completos->get($proyecto->id, []))),
                'total' => count($claves),
            ];
        }

        return $resultado;
    }

    /** Días naturales en la fase actual, en la zona de presentación; null si el proyecto está cerrado. */
    public static function diasEnFase(Proyecto $proyecto): ?int
    {
        if ($proyecto->estaCerrado()) {
            return null;
        }

        return (int) Fechas::local($proyecto->fase_iniciada_en)->startOfDay()->diffInDays(Fechas::ahora()->startOfDay());
    }
}
