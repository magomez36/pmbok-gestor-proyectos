<?php

namespace App\Services\Cierre;

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Services\Portafolio\Fases\AprobacionFase;
use App\Services\Portafolio\Fases\MotorFases;
use Illuminate\Validation\ValidationException;

/**
 * Aprobación del cierre y archivo del proyecto (spec 009, historia 4; FR-011 a FR-013; research D-08).
 *
 * Primero, en una transacción propia, vuelve a comprobar las tres condiciones y reabre lo que ya no se cumple (queda
 * confirmado aunque después no se cierre). Si no falta nada, cierra con `MotorFases::avanzar()` de la 003, que abre su
 * transacción, vuelve a comprobar los entregables obligatorios y registra el cierre con la aprobación.
 */
class CierreProyecto
{
    public function __construct(
        private readonly ReglasCierre $reglas,
        private readonly CondicionesCierre $condiciones,
        private readonly MotorFases $motor,
    ) {}

    /**
     * Qué falta para cerrar, con el motivo de cada entregable (sin cambiar nada), o null si se puede cerrar.
     */
    public function pendientes(Proyecto $proyecto): ?string
    {
        $nombres = DefinicionEntregable::query()->whereIn('clave', CondicionesCierre::CLAVES)->pluck('nombre', 'clave');
        $completos = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)
            ->whereIn('clave', CondicionesCierre::CLAVES)->where('completado', true)->pluck('clave')->all();
        $faltas = [];

        foreach ($this->condiciones->motivos($proyecto) as $clave => $motivo) {
            if ($motivo !== null || ! in_array($clave, $completos, true)) {
                $faltas[] = ($nombres[$clave] ?? $clave).' ('.($motivo ?? 'falta registrarlo en su pantalla.').')';
            }
        }

        return $faltas === [] ? $this->motor->impedimentoParaAvanzar($proyecto) : 'Falta: '.implode('; ', $faltas).'.';
    }

    public function cerrar(Proyecto $proyecto, AprobacionFase $aprobacion): Proyecto
    {
        $actual = $this->reglas->cambiar($proyecto->id, fn (Proyecto $releido) => $releido);
        $this->reglas->exigir($this->pendientes($actual));

        try {
            return $this->motor->avanzar($actual, Fase::Cierre, $aprobacion);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages([ReglasCierre::CAMPO => collect($error->errors())->flatten()->first()]);
        }
    }
}
