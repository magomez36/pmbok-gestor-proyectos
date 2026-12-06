<?php

namespace App\Services\Portafolio;

use App\Models\DefinicionEntregable;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Configuración de los entregables de cada fase por el Superadmin (spec 003, FR-012, FR-014;
 * research D-04, D-12; data-model.md → definiciones_entregables). Las definiciones no se borran:
 * se desactivan. Los cambios cuentan al momento en los proyectos de esa fase, porque MotorFases lee
 * siempre el catálogo vigente.
 */
class CatalogoEntregablesService
{
    /** Campos que se pueden editar; la fase, el modo, la clave y la spec no cambian. */
    private const EDITABLES = ['nombre', 'descripcion', 'dominios', 'obligatorio', 'activo', 'orden'];

    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * Todas las definiciones (también las inactivas), agrupadas por fase en el orden del ciclo de vida.
     *
     * @return array<string, Collection<int, DefinicionEntregable>>
     */
    public function porFase(): array
    {
        $todas = DefinicionEntregable::query()->orderBy('orden')->orderBy('nombre')->get();

        $porFase = [];
        foreach (Fase::enOrden() as $fase) {
            $porFase[$fase->value] = $todas->filter(fn (DefinicionEntregable $d) => $d->fase === $fase)->values();
        }

        return $porFase;
    }

    /**
     * Crea un entregable manual y activo con una clave propia (`personalizado.<ulid>`). Sin orden, va
     * al final de su fase.
     *
     * @param  array{fase: string, nombre: string, descripcion: string, dominios: list<string>, obligatorio: bool, orden?: int|null}  $datos
     */
    public function crear(array $datos): DefinicionEntregable
    {
        $fase = Fase::from($datos['fase']);

        return DB::connection('mongodb')->transaction(function () use ($datos, $fase) {
            $definicion = DefinicionEntregable::query()->create([
                'clave' => 'personalizado.'.Str::lower((string) Str::ulid()),
                'fase' => $fase,
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'],
                'dominios' => self::dominios($datos['dominios']),
                'obligatorio' => $datos['obligatorio'],
                'activo' => true,
                'modo' => ModoCumplimiento::Manual,
                'spec' => null,
                'orden' => $datos['orden'] ?? $this->siguienteOrden($fase),
            ]);

            $this->auditoria->registrar(
                'portafolio.definicion_entregable.creada',
                "Entregable creado en la fase {$fase->etiqueta()}",
                self::elemento($definicion),
                Cambios::entre([], $definicion->only(['clave', 'fase', 'nombre', 'descripcion', 'dominios', 'obligatorio', 'activo', 'modo', 'orden'])),
            );

            return $definicion;
        });
    }

    /**
     * Edita nombre, descripción, dominios, obligatoriedad, actividad y orden. Cualquier otro dato se ignora.
     *
     * @param  array<string, mixed>  $datos
     */
    public function actualizar(DefinicionEntregable $definicion, array $datos): DefinicionEntregable
    {
        $cambios = array_intersect_key($datos, array_flip(self::EDITABLES));
        if (isset($cambios['dominios'])) {
            /** @var list<string|DominioDesempeno> $dominios */
            $dominios = $cambios['dominios'];
            $cambios['dominios'] = self::dominios($dominios);

            // Las casillas llegan en el orden del PMBOK: si son los mismos dominios, se conserva el orden guardado.
            $actuales = array_map(fn (DominioDesempeno $d) => $d->value, $definicion->dominios);
            $nuevos = array_map(fn (DominioDesempeno $d) => $d->value, $cambios['dominios']);
            sort($actuales);
            sort($nuevos);
            if ($actuales === $nuevos) {
                unset($cambios['dominios']);
            }
        }

        return DB::connection('mongodb')->transaction(function () use ($definicion, $cambios) {
            $antes = $definicion->only(self::EDITABLES);
            $definicion->fill($cambios);
            $despues = $definicion->only(self::EDITABLES);
            $diferencias = Cambios::entre($antes, $despues);

            if ($diferencias === []) {
                return $definicion;
            }

            $definicion->save();

            $this->auditoria->registrar(
                'portafolio.definicion_entregable.editada',
                'Entregable de fase editado',
                self::elemento($definicion),
                $diferencias,
            );

            return $definicion;
        });
    }

    public static function elemento(DefinicionEntregable $definicion): ElementoAuditado
    {
        return new ElementoAuditado('Definición de entregable', $definicion->id, "{$definicion->nombre} · {$definicion->fase->etiqueta()}");
    }

    private function siguienteOrden(Fase $fase): int
    {
        $maximo = DefinicionEntregable::query()->where('fase', $fase->value)->max('orden');

        return (is_numeric($maximo) ? (int) $maximo : 0) + 10;
    }

    /**
     * Los dominios en el orden del PMBOK 7, sin repetidos.
     *
     * @param  list<string|DominioDesempeno>  $valores
     * @return list<DominioDesempeno>
     */
    private static function dominios(array $valores): array
    {
        $elegidos = array_map(fn ($v) => $v instanceof DominioDesempeno ? $v : DominioDesempeno::from($v), $valores);

        return array_values(array_filter(DominioDesempeno::cases(), fn (DominioDesempeno $d) => in_array($d, $elegidos, true)));
    }
}
