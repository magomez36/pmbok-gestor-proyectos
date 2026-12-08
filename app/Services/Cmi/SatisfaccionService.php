<?php

namespace App\Services\Cmi;

use App\Models\Enums\OrigenMedicion;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Control\ReglasControl;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use Carbon\CarbonImmutable;

/** Satisfacción del sponsor que registra el gerente (spec 010, FR-004, FR-011; research D-09). */
class SatisfaccionService
{
    public const INDICADOR = 'satisfaccion_sponsor';

    private const CAMPOS = ['valor', 'nota'];

    public function __construct(private readonly ReglasControl $reglas, private readonly Auditoria $auditoria) {}

    /** Guarda el valor de ese día; si ya había uno, lo sustituye. */
    public function registrar(Proyecto $proyecto, int $valor, CarbonImmutable $fecha, ?string $nota): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) use ($valor, $fecha, $nota) {
            $medicion = MedicionKpi::query()->firstOrNew(['proyecto_id' => $proyecto->id, 'indicador' => self::INDICADOR, 'fecha_corte' => $fecha]);
            $antes = $medicion->exists ? $medicion->only(self::CAMPOS) : [];
            $medicion->fill(['valor' => $valor, 'nota' => $nota, 'origen' => OrigenMedicion::Manual, 'registrada_por' => EntregablesDeFase::actor()])->save();

            $this->auditoria->registrar(
                'cmi.satisfaccion.registrada',
                'Registro de la satisfacción del sponsor',
                new ElementoAuditado('Proyecto', $proyecto->id, $proyecto->descripcionCorta()),
                Cambios::entre($antes, $medicion->only(self::CAMPOS), self::CAMPOS),
                datos: ['fecha' => $fecha->toDateString()],
                proyectoId: $proyecto->id,
            );
        });
    }
}
