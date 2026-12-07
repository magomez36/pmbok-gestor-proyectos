<?php

namespace App\Services\Portafolio\Fases;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Proyecto;
use App\Models\User;
use App\Policies\Portafolio\ProyectoPolicy;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Cumplimiento de los entregables de fase (spec 003; contracts/motor-fases.md → "EntregablesDeFase";
 * research D-04, D-11, D-13; FR-015).
 *
 * `completar()` y `reabrir()` son la API de las specs 004 a 009 para los entregables automáticos: no
 * abren transacción y participan en la de quien llama, junto con el cambio que cumple (o deja de
 * cumplir) la regla. Un uso indebido desde código lanza LogicException.
 */
class EntregablesDeFase
{
    public const MENSAJE_YA_COMPLETO = 'Este entregable ya está completo.';

    public const MENSAJE_NO_COMPLETO = 'Este entregable no está completo.';

    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * Marca como completo un entregable automático. Idempotente: si ya estaba completo, actualiza el
     * comentario y la referencia sin registrar de nuevo en la bitácora.
     */
    public function completar(Proyecto $proyecto, string $clave, string $comentario, ?ReferenciaEntregable $referencia = null): EntregableProyecto
    {
        return $this->marcarCompleto($proyecto, $this->automatico($proyecto, $clave), $comentario, $referencia);
    }

    /** Vuelve a pendiente un entregable automático cuya regla dejó de cumplirse. Idempotente. */
    public function reabrir(Proyecto $proyecto, string $clave, string $motivo): EntregableProyecto
    {
        return $this->marcarPendiente($proyecto, $this->automatico($proyecto, $clave), $motivo);
    }

    /**
     * Marca como completo un entregable manual, a petición del gerente (FR-015). Abre su propia
     * transacción; los errores de uso se devuelven como errores de validación en `entregable`.
     */
    public function completarManual(Proyecto $proyecto, string $clave, string $comentario): EntregableProyecto
    {
        $comentario = self::texto($comentario);
        $definicion = $this->manual($proyecto, $clave, completar: true);

        return DB::connection('mongodb')->transaction(fn () => $this->marcarCompleto($proyecto, $definicion, $comentario, null));
    }

    /** Vuelve a pendiente un entregable manual con el motivo (FR-015). Abre su propia transacción. */
    public function reabrirManual(Proyecto $proyecto, string $clave, string $motivo): EntregableProyecto
    {
        $motivo = self::texto($motivo);
        $definicion = $this->manual($proyecto, $clave, completar: false);

        return DB::connection('mongodb')->transaction(fn () => $this->marcarPendiente($proyecto, $definicion, $motivo));
    }

    protected function marcarCompleto(Proyecto $proyecto, DefinicionEntregable $definicion, string $comentario, ?ReferenciaEntregable $referencia): EntregableProyecto
    {
        $registro = $this->registro($proyecto, $definicion);
        $yaEstaba = $registro->exists && $registro->completado;

        $registro->fill([
            'fase' => $definicion->fase,
            'comentario' => $comentario,
            'referencia' => $referencia?->aArray(),
        ]);

        if (! $yaEstaba) {
            $registro->fill(['completado' => true, 'completado_en' => now(), 'completado_por' => self::actor()]);
        }

        $registro->save();

        if (! $yaEstaba) {
            $this->auditoria->registrar(
                'portafolio.entregable.completado',
                'Entregable de fase completado',
                $this->elemento($proyecto, $definicion, $registro),
                [new Cambio('completado', false, true)],
                ['clave' => $definicion->clave, 'comentario' => $comentario, 'referencia' => $referencia?->aArray()],
                $proyecto->id,
            );
        }

        return $registro;
    }

    protected function marcarPendiente(Proyecto $proyecto, DefinicionEntregable $definicion, string $motivo): EntregableProyecto
    {
        $registro = $this->registro($proyecto, $definicion);

        // Sin documento, o ya pendiente: no hay nada que reabrir.
        if (! $registro->exists || ! $registro->completado) {
            return $registro;
        }

        $registro->fill([
            'completado' => false,
            'completado_en' => null,
            'completado_por' => null,
            'reabierto_en' => now(),
            'reabierto_por' => self::actor(),
            'motivo_reapertura' => $motivo,
        ])->save();

        $this->auditoria->registrar(
            'portafolio.entregable.reabierto',
            'Entregable de fase reabierto',
            $this->elemento($proyecto, $definicion, $registro),
            [new Cambio('completado', true, false)],
            ['clave' => $definicion->clave, 'motivo' => $motivo],
            $proyecto->id,
        );

        return $registro;
    }

    /**
     * Quién hace la acción: el usuario de la sesión o, en consola y procesos, "Sistema".
     *
     * @return array{id: string|null, nombre: string}
     */
    public static function actor(): array
    {
        $usuario = Auth::user();

        return $usuario instanceof User
            ? ['id' => (string) $usuario->getKey(), 'nombre' => $usuario->name]
            : ['id' => null, 'nombre' => 'Sistema'];
    }

    /**
     * Por qué no se puede completar (o reabrir) a mano este entregable ahora mismo, o null si se puede.
     * Lo usan también las pantallas para no mostrar un formulario que fallaría.
     */
    public function impedimentoManual(Proyecto $proyecto, string $clave, bool $completar): ?string
    {
        $definicion = DefinicionEntregable::query()->where('clave', $clave)->first();

        return match (true) {
            $definicion === null => 'Este entregable no existe.',
            ! $definicion->esManual() => "Este entregable se completa automáticamente cuando se cumple: {$definicion->descripcion}",
            ! $definicion->activo => 'Este entregable está desactivado.',
            $proyecto->estaCerrado() => ProyectoPolicy::MENSAJE_CERRADO,
            $definicion->fase !== $proyecto->fase => "Este entregable es de la fase {$definicion->fase->etiqueta()}: solo se marcan a mano los de la fase actual.",
            $completar && $this->registro($proyecto, $definicion)->completado => self::MENSAJE_YA_COMPLETO,
            ! $completar && ! $this->registro($proyecto, $definicion)->completado => self::MENSAJE_NO_COMPLETO,
            default => null,
        };
    }

    private function manual(Proyecto $proyecto, string $clave, bool $completar): DefinicionEntregable
    {
        $impedimento = $this->impedimentoManual($proyecto, $clave, $completar);

        if ($impedimento !== null) {
            throw ValidationException::withMessages(['entregable' => $impedimento]);
        }

        return DefinicionEntregable::query()->where('clave', $clave)->firstOrFail();
    }

    private static function texto(string $texto): string
    {
        $texto = trim($texto);

        if ($texto === '') {
            throw ValidationException::withMessages(['comentario' => 'Escribe un comentario.']);
        }

        return $texto;
    }

    private function automatico(Proyecto $proyecto, string $clave): DefinicionEntregable
    {
        $definicion = DefinicionEntregable::query()->where('clave', $clave)->first();

        if ($definicion === null) {
            throw new LogicException("El entregable de fase «{$clave}» no existe en el catálogo.");
        }

        if ($definicion->esManual()) {
            throw new LogicException("El entregable de fase «{$clave}» es manual: lo marca el gerente, no una spec.");
        }

        if ($proyecto->estaCerrado()) {
            throw new LogicException("El proyecto {$proyecto->codigo} está cerrado: sus entregables de fase ya no cambian.");
        }

        return $definicion;
    }

    private function registro(Proyecto $proyecto, DefinicionEntregable $definicion): EntregableProyecto
    {
        return EntregableProyecto::query()->firstOrNew(
            ['proyecto_id' => $proyecto->id, 'clave' => $definicion->clave],
            ['fase' => $definicion->fase, 'completado' => false],
        );
    }

    private function elemento(Proyecto $proyecto, DefinicionEntregable $definicion, EntregableProyecto $registro): ElementoAuditado
    {
        return new ElementoAuditado('Entregable de fase', $registro->id, "{$definicion->nombre} · {$proyecto->codigo}");
    }
}
