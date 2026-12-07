<?php

namespace App\Services\Portafolio\Fases;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoTransicion;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Portafolio\GestionProyectosService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\UTCDateTime;

/**
 * Motor del ciclo de vida de un proyecto (spec 003, historia 3; contracts/motor-fases.md; research
 * D-01, D-02, D-10, D-13; FR-011 a FR-022). Es lo único que escribe la fase, el estado de cierre y el
 * historial de un proyecto.
 *
 * La autorización la hace la Policy antes (`cambiarFase`); aquí se comprueban las reglas del ciclo de
 * vida. Cada cambio es una transacción con su entrada de auditoría, y una actualización condicional
 * sobre la fase que la persona estaba viendo: si otro cambio llegó antes, no se aplica (FR-022).
 */
class MotorFases
{
    public const MENSAJE_FASE_CAMBIADA = 'La fase del proyecto cambió mientras tanto. Revisa la situación actual antes de volver a intentarlo.';

    public const MENSAJE_PAUSA = 'El proyecto está en pausa: no se puede cambiar de fase.';

    public const MENSAJE_CERRADO = 'El proyecto está cerrado.';

    public const MENSAJE_PRIMERA_FASE = 'El proyecto está en la primera fase.';

    /** Intentos de la transacción ante conflictos transitorios de MongoDB. */
    private const INTENTOS = 3;

    public function __construct(private readonly Auditoria $auditoria) {}

    /** Entregables de la fase actual, lo que falta y qué permite el ciclo de vida. Solo lectura. */
    public function estado(Proyecto $proyecto): EstadoFase
    {
        $definiciones = DefinicionEntregable::query()
            ->where('fase', $proyecto->fase->value)->where('activo', true)
            ->orderBy('orden')->orderBy('nombre')->get();

        $registros = EntregableProyecto::query()
            ->where('proyecto_id', $proyecto->id)->whereIn('clave', $definiciones->pluck('clave')->all())
            ->get()->keyBy('clave');

        $entregables = $definiciones->map(function (DefinicionEntregable $definicion) use ($registros) {
            $registro = $registros->get($definicion->clave);

            return new EntregableEnFase($definicion, $registro, $registro !== null && $registro->completado);
        })->values()->all();

        $faltantes = array_values(array_filter($entregables, fn (EntregableEnFase $e) => $e->definicion->obligatorio && ! $e->completado));
        $enCurso = $proyecto->estado === EstadoProyecto::EnCurso;

        return new EstadoFase(
            fase: $proyecto->fase,
            entregables: $entregables,
            faltantes: $faltantes,
            puedeAvanzar: $enCurso && $faltantes === [],
            puedeRetroceder: $enCurso && $proyecto->fase->anterior() !== null,
            resumen: $this->resumen($proyecto, $faltantes),
        );
    }

    /**
     * Pasos para x-ui.progreso-fases (research D-20): fases anteriores completadas, la actual con el
     * resumen de qué falta y las siguientes pendientes; con el proyecto cerrado, todas completadas.
     *
     * @return list<array{etiqueta: string, estado: string, url: string, detalle?: string}>
     */
    public function pasosDelIndicador(Proyecto $proyecto): array
    {
        $resumen = $this->estado($proyecto)->resumen;

        return array_map(function (Fase $fase) use ($proyecto, $resumen) {
            $estado = match (true) {
                $proyecto->estaCerrado(), $fase->numero() < $proyecto->fase->numero() => 'completado',
                $fase === $proyecto->fase => 'actual',
                default => 'pendiente',
            };
            $paso = ['etiqueta' => $fase->etiqueta(), 'estado' => $estado, 'url' => route('proyectos.show', $proyecto)];

            return $estado === 'actual' || ($proyecto->estaCerrado() && $fase === Fase::Cierre) ? [...$paso, 'detalle' => $resumen] : $paso;
        }, Fase::enOrden());
    }

    /** Por qué no se puede avanzar ahora mismo (o null si se puede), con el mensaje de rutas-http.md. */
    public function impedimentoParaAvanzar(Proyecto $proyecto): ?string
    {
        if ($proyecto->estaCerrado() || $proyecto->estaEnPausa()) {
            return $proyecto->estaCerrado() ? self::MENSAJE_CERRADO : self::MENSAJE_PAUSA;
        }

        $faltantes = $this->estado($proyecto)->faltantes;

        return $faltantes === [] ? null : 'Faltan entregables obligatorios: '.self::enumerar(
            array_map(fn (EntregableEnFase $e) => $e->definicion->nombre, $faltantes),
        ).'.';
    }

    /** Por qué no se puede retroceder ahora mismo (o null si se puede). */
    public function impedimentoParaRetroceder(Proyecto $proyecto): ?string
    {
        return match (true) {
            $proyecto->estaCerrado() => self::MENSAJE_CERRADO,
            $proyecto->estaEnPausa() => self::MENSAJE_PAUSA,
            $proyecto->fase->anterior() === null => self::MENSAJE_PRIMERA_FASE,
            default => null,
        };
    }

    /**
     * Pasa a la fase siguiente o, en Cierre, cierra el proyecto, con la aprobación registrada (FR-016,
     * FR-017, FR-020).
     */
    public function avanzar(Proyecto $proyecto, Fase $faseEsperada, AprobacionFase $aprobacion): Proyecto
    {
        return $this->transaccion(function () use ($proyecto, $faseEsperada, $aprobacion) {
            $actual = $this->comprobarQueSePuedeCambiar($proyecto, $faseEsperada);

            // Los obligatorios se comprueban dentro de la transacción, sobre el proyecto recién leído.
            $impedimento = $this->impedimentoParaAvanzar($actual);
            if ($impedimento !== null) {
                throw ValidationException::withMessages(['fase' => $impedimento]);
            }

            $completos = DefinicionEntregable::query()
                ->where('fase', $faseEsperada->value)->where('obligatorio', true)->where('activo', true)
                ->orderBy('orden')->orderBy('nombre')->pluck('clave')->all();
            $siguiente = $faseEsperada->siguiente();
            $ahora = CarbonImmutable::now();
            $cambios = $siguiente === null
                ? ['estado' => EstadoProyecto::Cerrado->value, 'cerrado_en' => new UTCDateTime($ahora)]
                : ['fase' => $siguiente->value, 'fase_iniciada_en' => new UTCDateTime($ahora)];

            $this->aplicar($actual, $faseEsperada, $cambios, $this->transicion(
                $siguiente === null ? TipoTransicion::Cierre : TipoTransicion::Avance,
                $faseEsperada,
                $siguiente,
                $aprobacion->aArray(),
                $aprobacion->comentario,
                $completos,
                $ahora,
            ));

            $datos = ['aprobacion' => $aprobacion->aArray(), 'comentario' => $aprobacion->comentario];

            if ($siguiente === null) {
                $this->auditoria->registrar('portafolio.proyecto.cerrado', 'Cierre del proyecto', GestionProyectosService::elemento($actual), [
                    new Cambio('estado', EstadoProyecto::EnCurso->value, EstadoProyecto::Cerrado->value),
                    new Cambio('cerrado_en', null, $ahora->utc()->toIso8601ZuluString()),
                ], $datos, $actual->id);
            } else {
                $this->auditoria->registrar('portafolio.fase.avanzada', 'Paso a la fase siguiente', GestionProyectosService::elemento($actual), [
                    new Cambio('fase', $faseEsperada->value, $siguiente->value),
                ], $datos, $actual->id);
            }

            return $actual->refresh();
        });
    }

    /** Vuelve a la fase inmediatamente anterior, con el motivo (FR-018, FR-019). */
    public function retroceder(Proyecto $proyecto, Fase $faseEsperada, string $motivo): Proyecto
    {
        return $this->transaccion(function () use ($proyecto, $faseEsperada, $motivo) {
            $actual = $this->comprobarQueSePuedeCambiar($proyecto, $faseEsperada);
            $anterior = $faseEsperada->anterior();

            if ($anterior === null) {
                throw ValidationException::withMessages(['fase' => self::MENSAJE_PRIMERA_FASE]);
            }

            $ahora = CarbonImmutable::now();
            $this->aplicar(
                $actual,
                $faseEsperada,
                ['fase' => $anterior->value, 'fase_iniciada_en' => new UTCDateTime($ahora)],
                $this->transicion(TipoTransicion::Retroceso, $faseEsperada, $anterior, null, $motivo, [], $ahora),
            );

            $this->auditoria->registrar('portafolio.fase.retrocedida', 'Retroceso de fase', GestionProyectosService::elemento($actual), [
                new Cambio('fase', $faseEsperada->value, $anterior->value),
            ], ['motivo' => $motivo], $actual->id);

            return $actual->refresh();
        });
    }

    /**
     * Relee el proyecto dentro de la transacción y comprueba el estado y la fase esperada.
     */
    private function comprobarQueSePuedeCambiar(Proyecto $proyecto, Fase $faseEsperada): Proyecto
    {
        $actual = Proyecto::query()->findOrFail($proyecto->id);

        $mensaje = match (true) {
            $actual->estaCerrado() => self::MENSAJE_CERRADO,
            $actual->estaEnPausa() => self::MENSAJE_PAUSA,
            $actual->fase !== $faseEsperada => self::MENSAJE_FASE_CAMBIADA,
            default => null,
        };

        if ($mensaje !== null) {
            throw ValidationException::withMessages(['fase' => $mensaje]);
        }

        return $actual;
    }

    /**
     * Actualización condicional: solo se aplica si el proyecto sigue en la fase esperada y en curso.
     *
     * @param  array<string, mixed>  $cambios
     * @param  array<string, mixed>  $transicion
     */
    private function aplicar(Proyecto $proyecto, Fase $faseEsperada, array $cambios, array $transicion): void
    {
        // Constructor de consultas sin Eloquent: así no se añade updated_at fuera del $set.
        $modificados = Proyecto::query()->toBase()
            ->where('_id', $proyecto->getKey())
            ->where('fase', $faseEsperada->value)
            ->where('estado', EstadoProyecto::EnCurso->value)
            ->update([
                '$set' => [...$cambios, 'updated_at' => new UTCDateTime(CarbonImmutable::now())],
                '$push' => ['transiciones' => $transicion],
            ]);

        if ($modificados !== 1) {
            throw ValidationException::withMessages(['fase' => self::MENSAJE_FASE_CAMBIADA]);
        }
    }

    /**
     * Entrada del historial (data-model.md → proyectos.transiciones[]).
     *
     * @param  array{fecha: string, nombre: string, rol: string}|null  $aprobacion
     * @param  list<string>  $completos
     * @return array<string, mixed>
     */
    private function transicion(TipoTransicion $tipo, Fase $desde, ?Fase $hacia, ?array $aprobacion, string $comentario, array $completos, CarbonImmutable $momento): array
    {
        return [
            'id' => (string) Str::ulid(),
            'tipo' => $tipo->value,
            'desde' => $desde->value,
            'hacia' => $hacia?->value,
            'aprobacion' => $aprobacion,
            'comentario' => $comentario,
            'registrada_por' => EntregablesDeFase::actor(),
            'registrada_en' => $momento->utc()->toIso8601ZuluString(),
            'entregables_completos' => $completos,
        ];
    }

    /**
     * @param  list<EntregableEnFase>  $faltantes
     */
    private function resumen(Proyecto $proyecto, array $faltantes): string
    {
        return match (true) {
            $proyecto->estaCerrado() => 'Proyecto cerrado',
            $proyecto->estaEnPausa() => 'Proyecto en pausa',
            $faltantes !== [] => (count($faltantes) === 1 ? 'Falta 1 entregable obligatorio: ' : 'Faltan '.count($faltantes).' entregables obligatorios: ')
                .self::enumerar(array_map(fn (EntregableEnFase $e) => $e->definicion->nombre, $faltantes)),
            $proyecto->fase->siguiente() === null => 'Lista para cerrar el proyecto',
            default => 'Lista para pasar a '.$proyecto->fase->siguiente()->etiqueta(),
        };
    }

    /**
     * "a", "a y b", "a, b y c".
     *
     * @param  list<string>  $elementos
     */
    private static function enumerar(array $elementos): string
    {
        $ultimo = array_pop($elementos);

        return $elementos === [] ? (string) $ultimo : implode(', ', $elementos).' y '.$ultimo;
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $operacion
     * @return T
     */
    private function transaccion(\Closure $operacion): mixed
    {
        return DB::connection('mongodb')->transaction($operacion, self::INTENTOS);
    }
}
