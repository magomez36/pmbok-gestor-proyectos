<?php

namespace App\Services\Cierre;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;

/**
 * Resumen del cierre (spec 009, FR-019): los entregables de la fase con su estado, lo que falta y un aviso si uno completo
 * ya no se cumple (se reabrirá en la siguiente acción del cierre; research D-04).
 */
class ResumenCierre
{
    /** Pantalla donde se completa cada entregable del Cierre. */
    public const PANTALLAS = [
        CondicionesCierre::ACEPTACION => 'cierre.aceptacion.show',
        CondicionesCierre::INFORME => 'cierre.informe.show',
        CondicionesCierre::LECCIONES => 'cierre.lecciones.index',
    ];

    public const SIN_REGISTRAR = 'Falta registrarlo en su pantalla.';

    public function __construct(private readonly CondicionesCierre $condiciones) {}

    /**
     * @return array{entregables: list<array{clave: string, nombre: string, obligatorio: bool, completo: bool, motivo: string|null, aviso: string|null, url: string}>, completos: int, total: int}
     */
    public function entregables(Proyecto $proyecto): array
    {
        $definiciones = DefinicionEntregable::query()->where('fase', Fase::Cierre->value)->where('activo', true)->orderBy('orden')->get();
        $completos = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('fase', Fase::Cierre->value)->pluck('completado', 'clave');
        $motivos = $proyecto->estaCerrado() ? [] : $this->condiciones->motivos($proyecto);

        $lista = $definiciones->map(function (DefinicionEntregable $definicion) use ($proyecto, $completos, $motivos) {
            $completo = (bool) ($completos[$definicion->clave] ?? false);
            $pantalla = self::PANTALLAS[$definicion->clave] ?? null;
            $motivo = $pantalla === null ? 'Lo marca el gerente desde el detalle del proyecto.' : ($motivos[$definicion->clave] ?? null);

            return [
                'clave' => $definicion->clave,
                'nombre' => $definicion->nombre,
                'obligatorio' => $definicion->obligatorio,
                'completo' => $completo,
                'motivo' => $completo ? null : ($motivo ?? self::SIN_REGISTRAR),
                'aviso' => $completo && $pantalla !== null && $motivo !== null ? "Ya no se cumple: {$motivo} Se reabrirá en la próxima acción del cierre." : null,
                'url' => route($pantalla ?? 'proyectos.show', $proyecto),
            ];
        })->values()->all();

        return [
            'entregables' => $lista,
            'completos' => count(array_filter($lista, fn (array $entregable) => $entregable['completo'])),
            'total' => count($lista),
        ];
    }
}
