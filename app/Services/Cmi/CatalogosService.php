<?php

namespace App\Services\Cmi;

use App\Models\Catalogo;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Valores de los catálogos (spec 010, FR-008, FR-011; research D-08). No se borran: los proyectos guardan su clave,
 * que tampoco cambia. Cada operación lee y escribe el catálogo en la misma transacción.
 *
 * @phpstan-type Valor array{clave: string, nombre: string, activo: bool}
 */
class CatalogosService
{
    public const MENSAJE_REPETIDO = 'Ya hay un valor con ese nombre en el catálogo.';

    public const MENSAJE_ULTIMO = 'Es el único valor activo del catálogo: activa o añade otro antes de desactivarlo.';

    private const CAMPOS = ['nombre', 'activo'];

    public function __construct(private readonly Auditoria $auditoria) {}

    public function crear(Catalogo $catalogo, string $nombre): void
    {
        $this->cambiar($catalogo, function (Catalogo $vigente) use ($nombre) {
            $valores = $vigente->valores;
            $this->exigirNombreLibre($valores, $nombre);

            $valor = ['clave' => self::claveLibre($nombre, array_column($valores, 'clave')), 'nombre' => $nombre, 'activo' => true];
            $vigente->update(['valores' => [...$valores, $valor]]);
            $this->anotar($vigente, 'cmi.catalogo.valor_creado', 'Valor de catálogo creado', $nombre, Cambios::entre([], $valor));
        });
    }

    public function editar(Catalogo $catalogo, string $clave, string $nombre, bool $activo): void
    {
        $this->cambiar($catalogo, function (Catalogo $vigente) use ($clave, $nombre, $activo) {
            $valores = $vigente->valores;
            $indice = array_search($clave, array_column($valores, 'clave'), true);
            abort_if($indice === false, 404);

            $otros = array_values(array_filter($valores, fn (array $valor) => $valor['clave'] !== $clave));
            $this->exigirNombreLibre($otros, $nombre);
            if (! $activo && ! in_array(true, array_column($otros, 'activo'), true)) {
                throw ValidationException::withMessages(['activo' => self::MENSAJE_ULTIMO]);
            }

            $nuevo = ['clave' => $clave, 'nombre' => $nombre, 'activo' => $activo];
            $cambios = Cambios::entre($valores[$indice], $nuevo, self::CAMPOS);
            if ($cambios !== []) {
                $valores[$indice] = $nuevo;
                $vigente->update(['valores' => $valores]);
                $this->anotar($vigente, 'cmi.catalogo.valor_editado', 'Valor de catálogo editado', $nombre, $cambios);
            }
        });
    }

    /** @param  Closure(Catalogo): void  $operacion */
    private function cambiar(Catalogo $catalogo, Closure $operacion): void
    {
        DB::connection('mongodb')->transaction(fn () => $operacion(Catalogo::query()->whereKey($catalogo->getKey())->firstOrFail()));
    }

    /** @param  list<Valor>  $valores */
    private function exigirNombreLibre(array $valores, string $nombre): void
    {
        $comparable = fn (string $texto) => Str::lower(Str::ascii($texto));

        if (in_array($comparable($nombre), array_map($comparable, array_column($valores, 'nombre')), true)) {
            throw ValidationException::withMessages(['nombre' => self::MENSAJE_REPETIDO]);
        }
    }

    /** @param  list<string>  $ocupadas */
    private static function claveLibre(string $nombre, array $ocupadas): string
    {
        $slug = Str::slug($nombre, '_');
        $base = $slug === '' ? 'valor' : $slug;

        $clave = $base;
        for ($numero = 2; in_array($clave, $ocupadas, true); $numero++) {
            $clave = "{$base}_{$numero}";
        }

        return $clave;
    }

    /** @param  list<Cambio>  $cambios */
    private function anotar(Catalogo $catalogo, string $accion, string $descripcion, string $nombre, array $cambios): void
    {
        $this->auditoria->registrar($accion, $descripcion, new ElementoAuditado('Catálogo', $catalogo->id, "{$catalogo->nombre} · {$nombre}"), $cambios);
    }
}
