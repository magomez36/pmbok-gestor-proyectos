<?php

namespace App\Services\Control;

use App\Models\Enums\EstadoRiesgo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Control\Indicadores\FuenteIndicadores;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Support\Fechas;
use Illuminate\Support\Collection;

/** Seguimiento de los riesgos (spec 008, FR-012, FR-013). El alta y la valoración son de la spec 006. */
class RiesgosService
{
    public function __construct(
        private readonly ReglasControl $reglas,
        private readonly EntregablesControl $entregables,
        private readonly Auditoria $auditoria,
    ) {}

    /**
     * Primero los abiertos, de mayor a menor severidad.
     *
     * @return Collection<int, Riesgo>
     */
    public function listar(Proyecto $proyecto): Collection
    {
        return Riesgo::query()->where('proyecto_id', $proyecto->id)->with('responsable')->get()->toBase()
            ->sortBy([
                fn (Riesgo $a, Riesgo $b) => ($a->estado === EstadoRiesgo::Cerrado) <=> ($b->estado === EstadoRiesgo::Cerrado),
                ['severidad', 'desc'],
                ['codigo', 'asc'],
            ])->values();
    }

    public static function esAlto(Riesgo $riesgo): bool
    {
        return $riesgo->estado !== EstadoRiesgo::Cerrado && $riesgo->severidad >= FuenteIndicadores::SEVERIDAD_ALTA;
    }

    public function registrarSeguimiento(Riesgo $riesgo, EstadoRiesgo $estado, string $nota): void
    {
        $this->reglas->cambiar($riesgo->proyecto_id, function (Proyecto $proyecto) use ($riesgo, $estado, $nota) {
            $riesgo = Riesgo::query()->whereKey($riesgo->getKey())->firstOrFail();
            $antes = $riesgo->only(['estado']);
            $riesgo->update(['estado' => $estado, 'seguimientos' => [...$riesgo->seguimientos, [
                'fecha' => Fechas::ahora()->toDateString(), 'estado' => $estado->value, 'nota' => $nota, 'registrado_por' => EntregablesDeFase::actor(),
            ]]]);

            $this->auditoria->registrar(
                'control.riesgo.seguimiento',
                'Seguimiento de un riesgo',
                new ElementoAuditado('Riesgo', $riesgo->id, $riesgo->codigo),
                Cambios::entre($antes, $riesgo->only(['estado'])),
                ['nota' => $nota],
                $proyecto->id,
            );
            $this->entregables->revisarRiesgos($proyecto);
        });
    }
}
