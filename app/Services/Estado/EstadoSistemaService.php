<?php

namespace App\Services\Estado;

use Carbon\CarbonImmutable;

/**
 * Construye el estado del sistema a partir de la configuración y de sus dependencias.
 */
final class EstadoSistemaService
{
    public function __construct(private readonly VerificadorBaseDatos $verificadorBaseDatos) {}

    public function comprobar(): EstadoSistema
    {
        return new EstadoSistema(
            aplicacion: (string) config('app.name'),
            version: (string) config('app.version'),
            commit: is_string(config('app.commit')) ? config('app.commit') : null,
            entorno: (string) config('app.env'),
            comprobadoEn: CarbonImmutable::now('UTC'),
            dependencias: [$this->verificadorBaseDatos->verificar()],
        );
    }
}
