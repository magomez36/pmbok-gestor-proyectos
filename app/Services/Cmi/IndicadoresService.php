<?php

namespace App\Services\Cmi;

use App\Models\IndicadorKpi;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Support\Facades\DB;

/** Meta y umbrales de los indicadores (spec 010, FR-007, FR-011). Los semáforos leen siempre los vigentes. */
class IndicadoresService
{
    private const EDITABLES = ['meta', 'umbral_verde', 'umbral_amarillo'];

    public function __construct(private readonly Auditoria $auditoria) {}

    /** @param  array{meta: float, umbral_verde: float, umbral_amarillo: float}  $datos */
    public function actualizar(IndicadorKpi $indicador, array $datos): void
    {
        DB::connection('mongodb')->transaction(function () use ($indicador, $datos) {
            $vigente = IndicadorKpi::query()->whereKey($indicador->getKey())->firstOrFail();
            $cambios = Cambios::entre($vigente->only(self::EDITABLES), $datos, self::EDITABLES);
            if ($cambios === []) {
                return;
            }

            $vigente->update($datos);
            $this->auditoria->registrar('cmi.indicador.editado', 'Meta o umbrales de un indicador editados', new ElementoAuditado('Indicador', $vigente->id, $vigente->nombre), $cambios);
        });
    }
}
