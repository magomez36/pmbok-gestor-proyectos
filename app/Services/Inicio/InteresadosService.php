<?php

namespace App\Services\Inicio;

use App\Models\Comunicacion;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registro de interesados del proyecto (spec 004, historia 3; FR-008 a FR-011, FR-017).
 *
 * Cada alta, edición y baja es una transacción de MongoDB con su entrada en la bitácora y el entregable de
 * Inicio `inicio.registro_interesados`: se completa con el primer interesado y se reabre al borrar el último
 * (research D-05, D-08). Se puede trabajar en cualquier fase mientras el proyecto no esté cerrado (D-04).
 */
class InteresadosService
{
    public const CLAVE_ENTREGABLE = 'inicio.registro_interesados';

    public const MOTIVO_SIN_INTERESADOS = 'Ya no hay interesados registrados.';

    public const POR_PAGINA = 20;

    /** Campos del interesado que se registran en la bitácora. */
    private const CAMPOS = ['nombre', 'cargo', 'organizacion', 'correo', 'es_interno', 'poder', 'interes', 'estrategia', 'es_patrocinador'];

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly EntregablesDeFase $entregables,
        private readonly ReglasInicio $reglas,
    ) {}

    /**
     * @param  array{nombre: string, cargo: string, organizacion: string, correo: string|null, es_interno: bool, poder: int, interes: int, estrategia: string, es_patrocinador: bool}  $datos
     */
    public function crear(Proyecto $proyecto, array $datos): Interesado
    {
        $proyecto = $this->releer($proyecto->id);
        $this->comprobarReglas($proyecto);

        return $this->transaccion(function () use ($proyecto, $datos) {
            $interesado = Interesado::query()->forceCreate([...$this->atributos($datos), 'proyecto_id' => $proyecto->id]);

            $this->auditoria->registrar(
                'inicio.interesado.creado',
                'Alta de un interesado',
                self::elemento($interesado, $proyecto),
                Cambios::entre([], $interesado->only(self::CAMPOS), self::CAMPOS),
                proyectoId: $proyecto->id,
            );

            $this->sincronizarEntregable($proyecto);

            return $interesado;
        });
    }

    /**
     * @param  array{nombre: string, cargo: string, organizacion: string, correo: string|null, es_interno: bool, poder: int, interes: int, estrategia: string, es_patrocinador: bool}  $datos
     */
    public function actualizar(Interesado $interesado, array $datos): Interesado
    {
        $proyecto = $this->releer($interesado->proyecto_id);
        $this->comprobarReglas($proyecto);

        return $this->transaccion(function () use ($interesado, $datos, $proyecto) {
            $interesado->fill($this->atributos($datos))->save();
            $cambios = Cambios::delModelo($interesado);

            if ($cambios !== []) {
                $this->auditoria->registrar('inicio.interesado.editado', 'Edición de un interesado', self::elemento($interesado, $proyecto), $cambios, proyectoId: $proyecto->id);
            }

            return $interesado;
        });
    }

    /**
     * Borra el interesado (sus datos quedan en la bitácora) y devuelve cuántos quedan en el registro.
     */
    public function eliminar(Interesado $interesado): int
    {
        $proyecto = $this->releer($interesado->proyecto_id);
        $this->comprobarReglas($proyecto);

        if (($impedimento = $this->impedimentoParaEliminar($interesado)) !== null) {
            throw ValidationException::withMessages(['interesado' => $impedimento]);
        }

        return $this->transaccion(function () use ($interesado, $proyecto) {
            $anteriores = $interesado->only(self::CAMPOS);
            $interesado->delete();

            $this->auditoria->registrar(
                'inicio.interesado.eliminado',
                'Baja de un interesado',
                self::elemento($interesado, $proyecto),
                Cambios::entre($anteriores, [], self::CAMPOS),
                proyectoId: $proyecto->id,
            );

            return $this->sincronizarEntregable($proyecto);
        });
    }

    /** Motivo por el que no se puede borrar: es audiencia de alguna comunicación del plan (spec 006). */
    public function impedimentoParaEliminar(Interesado $interesado): ?string
    {
        $comunicaciones = Comunicacion::query()
            ->where('proyecto_id', $interesado->proyecto_id)
            ->where('interesado_ids', $interesado->id)
            ->count();

        if ($comunicaciones === 0) {
            return null;
        }

        return $comunicaciones === 1
            ? 'No se puede eliminar: forma parte de la audiencia de 1 comunicación del plan. Quítalo antes de esa comunicación.'
            : "No se puede eliminar: forma parte de la audiencia de {$comunicaciones} comunicaciones del plan. Quítalo antes de esas comunicaciones.";
    }

    /** @return LengthAwarePaginator<int, Interesado> */
    public function listar(Proyecto $proyecto): LengthAwarePaginator
    {
        return Interesado::query()->where('proyecto_id', $proyecto->id)->orderBy('nombre')->orderBy('_id')->paginate(self::POR_PAGINA);
    }

    /**
     * Todos los interesados del proyecto, para la matriz.
     *
     * @return Collection<int, Interesado>
     */
    public function todos(Proyecto $proyecto): Collection
    {
        return Interesado::query()->where('proyecto_id', $proyecto->id)->orderBy('nombre')->orderBy('_id')->get();
    }

    public static function elemento(Interesado $interesado, Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Interesado', $interesado->id, "{$interesado->nombre} ({$proyecto->codigo})");
    }

    /**
     * Completa el entregable con el número de interesados, o lo reabre si no queda ninguno (D-05).
     * Devuelve cuántos interesados hay.
     */
    private function sincronizarEntregable(Proyecto $proyecto): int
    {
        $total = Interesado::query()->where('proyecto_id', $proyecto->id)->count();

        if ($total === 0) {
            $this->entregables->reabrir($proyecto, self::CLAVE_ENTREGABLE, self::MOTIVO_SIN_INTERESADOS);

            return 0;
        }

        $texto = $total === 1 ? '1 interesado' : "{$total} interesados";
        $this->entregables->completar(
            $proyecto,
            self::CLAVE_ENTREGABLE,
            "Registro con {$texto}.",
            new ReferenciaEntregable('Registro de interesados', $proyecto->id, $texto),
        );

        return $total;
    }

    /**
     * @param  array{nombre: string, cargo: string, organizacion: string, correo: string|null, es_interno: bool, poder: int, interes: int, estrategia: string, es_patrocinador: bool}  $datos
     * @return array<string, mixed>
     */
    private function atributos(array $datos): array
    {
        return array_intersect_key($datos, array_flip(self::CAMPOS));
    }

    private function comprobarReglas(Proyecto $proyecto): void
    {
        $impedimento = $this->reglas->impedimentoParaInteresados($proyecto);

        if ($impedimento !== null) {
            throw ValidationException::withMessages(['interesado' => $impedimento]);
        }
    }

    /** El proyecto leído de nuevo: su estado puede haber cambiado (por ejemplo, cerrado en otra pestaña). */
    private function releer(string $proyectoId): Proyecto
    {
        return Proyecto::query()->findOrFail($proyectoId);
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operacion
     * @return T
     */
    private function transaccion(Closure $operacion): mixed
    {
        return DB::connection('mongodb')->transaction($operacion);
    }
}
