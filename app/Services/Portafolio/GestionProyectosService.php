<?php

namespace App\Services\Portafolio;

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Rol;
use App\Models\User;
use App\Policies\Portafolio\ProyectoPolicy;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\Regex;
use MongoDB\Driver\Exception\BulkWriteException;

/**
 * Alta y administración de proyectos por el Superadmin (spec 003, historia 1; FR-001 a FR-004 y FR-006;
 * research D-13; data-model.md → "Acciones que registra la 003").
 *
 * Cada cambio y su entrada de auditoría van en la misma transacción: si la bitácora falla, el cambio
 * se deshace. Las reglas incumplidas se lanzan como errores de validación en el campo que corresponde,
 * como en la 002. Las reglas también las comprueban los Form Requests; aquí se repiten porque el
 * servicio es la última barrera (dos altas simultáneas, un gerente desactivado mientras tanto).
 */
class GestionProyectosService
{
    public const MENSAJE_GERENTE = 'Elige un gerente de proyecto activo.';

    public const POR_PAGINA = 25;

    private const CAMPOS_DE_DATOS = ['nombre', 'descripcion'];

    /** Código de error de MongoDB para una clave única repetida. */
    private const CLAVE_DUPLICADA = 11000;

    public function __construct(
        private readonly Auditoria $auditoria,
        private readonly AccesoProyectos $acceso,
    ) {}

    /**
     * @param  array{codigo: string, nombre: string, descripcion?: string|null, gerente_id: string}  $datos
     */
    public function crear(array $datos): Proyecto
    {
        $gerente = $this->gerenteActivo($datos['gerente_id']);
        $codigo = Proyecto::normalizarCodigo($datos['codigo']);

        if (Proyecto::query()->where('codigo', $codigo)->exists()) {
            throw $this->codigoRepetido($codigo);
        }

        try {
            return $this->transaccion(function () use ($datos, $gerente, $codigo) {
                $proyecto = Proyecto::query()->forceCreate([
                    'codigo' => $codigo,
                    'nombre' => $datos['nombre'],
                    'descripcion' => $this->textoOpcional($datos['descripcion'] ?? null),
                    'gerente_id' => (string) $gerente->getKey(),
                    'estado' => EstadoProyecto::EnCurso,
                    'fase' => Fase::Inicio,
                    'fase_iniciada_en' => now(),
                    'transiciones' => [],
                ]);

                $campos = ['codigo', 'nombre', 'descripcion', 'gerente_id', 'estado', 'fase'];
                $this->auditoria->registrar(
                    'portafolio.proyecto.creado',
                    'Alta de proyecto',
                    self::elemento($proyecto),
                    Cambios::entre([], $proyecto->only($campos), $campos),
                    ['gerente' => $gerente->name],
                    $proyecto->id,
                );

                return $proyecto;
            });
        } catch (BulkWriteException $error) {
            // Dos altas simultáneas con el mismo código: el índice único decide.
            throw $error->getCode() === self::CLAVE_DUPLICADA ? $this->codigoRepetido($codigo) : $error;
        }
    }

    /**
     * Edición de los datos generales, cambio de gerente y pausa o reanudación. Cada aspecto que cambia
     * queda en su propia entrada de la bitácora; si no cambia nada, no se registra nada.
     *
     * @param  array{nombre: string, descripcion?: string|null, gerente_id: string, estado: string}  $datos
     */
    public function actualizar(Proyecto $proyecto, array $datos): Proyecto
    {
        if ($proyecto->estaCerrado()) {
            throw ValidationException::withMessages(['estado' => ProyectoPolicy::MENSAJE_CERRADO]);
        }

        $estado = EstadoProyecto::tryFrom($datos['estado']);
        if (! in_array($estado, [EstadoProyecto::EnCurso, EstadoProyecto::EnPausa], true)) {
            throw ValidationException::withMessages(['estado' => 'Elige si el proyecto está en curso o en pausa.']);
        }

        // Un gerente que se desactivó puede seguir asignado mientras no se cambie (aviso en la edición).
        $gerenteAnterior = $proyecto->gerente;
        $gerenteNuevo = $datos['gerente_id'] === $proyecto->gerente_id ? $gerenteAnterior : $this->gerenteActivo($datos['gerente_id']);

        return $this->transaccion(function () use ($proyecto, $datos, $estado, $gerenteAnterior, $gerenteNuevo) {
            // Se relee dentro de la transacción: si el gerente lo cerró mientras tanto, no se reabre (FR-020).
            $proyecto = Proyecto::query()->whereKey($proyecto->getKey())->firstOrFail();
            if ($proyecto->estaCerrado()) {
                throw ValidationException::withMessages(['estado' => ProyectoPolicy::MENSAJE_CERRADO]);
            }

            $antes = $proyecto->only([...self::CAMPOS_DE_DATOS, 'gerente_id', 'estado']);
            $proyecto->fill([
                'nombre' => $datos['nombre'],
                'descripcion' => $this->textoOpcional($datos['descripcion'] ?? null),
                'gerente_id' => $datos['gerente_id'],
                'estado' => $estado,
            ])->save();
            $despues = $proyecto->only([...self::CAMPOS_DE_DATOS, 'gerente_id', 'estado']);

            $this->registrarSiCambia($proyecto, 'portafolio.proyecto.editado', 'Edición de datos del proyecto', Cambios::entre($antes, $despues, self::CAMPOS_DE_DATOS));
            $this->registrarSiCambia($proyecto, 'portafolio.proyecto.gerente_cambiado', 'Cambio de gerente del proyecto', Cambios::entre($antes, $despues, ['gerente_id']), [
                'gerente_anterior' => $gerenteAnterior?->name,
                'gerente_nuevo' => $gerenteNuevo?->name,
            ]);

            $pausado = $estado === EstadoProyecto::EnPausa;
            $this->registrarSiCambia(
                $proyecto,
                $pausado ? 'portafolio.proyecto.pausado' : 'portafolio.proyecto.reanudado',
                $pausado ? 'Pausa del proyecto' : 'Reanudación del proyecto',
                Cambios::entre($antes, $despues, ['estado']),
            );

            return $proyecto;
        });
    }

    /**
     * Página del portafolio con los filtros aplicados (FR-005; research D-27). El gerente ve solo sus
     * proyectos y no puede filtrar por otro gerente.
     *
     * @param  array{buscar?: string|null, fase?: string|null, estado?: string|null, gerente?: string|null}  $filtros
     * @return LengthAwarePaginator<int, Proyecto>
     */
    public function listar(User $usuario, array $filtros = []): LengthAwarePaginator
    {
        return $this->consulta($usuario, $filtros)->with('gerente')->paginate(self::POR_PAGINA)->withQueryString();
    }

    /**
     * Consulta del listado, ordenada por nombre; cada filtro tiene su índice (research D-23).
     *
     * @param  array{buscar?: string|null, fase?: string|null, estado?: string|null, gerente?: string|null}  $filtros
     * @return Builder<Proyecto>
     */
    public function consulta(User $usuario, array $filtros = []): Builder
    {
        /** @var Builder<Proyecto> $consulta */
        $consulta = $this->acceso->limitarConsulta(Proyecto::query(), $usuario)->orderBy('nombre');
        $buscar = trim((string) ($filtros['buscar'] ?? ''));

        if ($buscar !== '') {
            // Búsqueda literal: se escapan los metacaracteres de la expresión regular.
            $patron = new Regex(preg_quote($buscar), 'i');
            $consulta->where(fn ($q) => $q->where('codigo', 'regex', $patron)->orWhere('nombre', 'regex', $patron));
        }

        foreach (['fase', 'estado'] as $campo) {
            if (filled($filtros[$campo] ?? null)) {
                $consulta->where($campo, $filtros[$campo]);
            }
        }

        if ($usuario->esSuperadmin() && filled($filtros['gerente'] ?? null)) {
            $consulta->where('gerente_id', $filtros['gerente']);
        }

        return $consulta;
    }

    /**
     * Gerentes (activos o no) para el filtro del listado.
     *
     * @return array<string, string>
     */
    public function gerentesParaFiltrar(): array
    {
        return User::query()->where('rol', Rol::Administrador->value)->orderBy('name')->get()
            ->mapWithKeys(fn (User $u) => [(string) $u->getKey() => $u->activo ? $u->name : "{$u->name} (desactivado)"])->all();
    }

    /**
     * Gerentes de proyecto activos, por nombre, para elegir el gerente de un proyecto.
     *
     * @return array<string, string> id => nombre
     */
    public function gerentesDisponibles(): array
    {
        return User::query()->where('rol', Rol::Administrador->value)->where('activo', true)->orderBy('name')->get()
            ->mapWithKeys(fn (User $usuario) => [(string) $usuario->getKey() => $usuario->name])
            ->all();
    }

    public static function elemento(Proyecto $proyecto): ElementoAuditado
    {
        return new ElementoAuditado('Proyecto', $proyecto->id, $proyecto->descripcionCorta());
    }

    /**
     * @param  list<Cambio>  $cambios
     * @param  array<string, mixed>  $datos
     */
    private function registrarSiCambia(Proyecto $proyecto, string $accion, string $descripcion, array $cambios, array $datos = []): void
    {
        if ($cambios !== []) {
            $this->auditoria->registrar($accion, $descripcion, self::elemento($proyecto), $cambios, $datos, $proyecto->id);
        }
    }

    private function gerenteActivo(mixed $id): User
    {
        $gerente = is_string($id) && $id !== '' ? User::query()->find($id) : null;

        if (! $gerente instanceof User || ! $gerente->esGerente() || ! $gerente->activo) {
            throw ValidationException::withMessages(['gerente_id' => self::MENSAJE_GERENTE]);
        }

        return $gerente;
    }

    private function codigoRepetido(string $codigo): ValidationException
    {
        return ValidationException::withMessages(['codigo' => "Ya existe un proyecto con el código {$codigo}."]);
    }

    private function textoOpcional(?string $texto): ?string
    {
        $texto = trim((string) $texto);

        return $texto === '' ? null : $texto;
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
