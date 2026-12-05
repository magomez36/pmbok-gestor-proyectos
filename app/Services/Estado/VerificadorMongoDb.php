<?php

namespace App\Services\Estado;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use MongoDB\Laravel\Connection;
use Throwable;

/**
 * Comprueba MongoDB con el comando ping sobre la base admin (D-10).
 * El tiempo límite lo fijan las opciones de la conexión (DB_TIMEOUT_MS, 2 s por defecto).
 */
final class VerificadorMongoDb implements VerificadorBaseDatos
{
    public const NOMBRE = 'base_datos';

    public const ETIQUETA = 'Base de datos';

    public function verificar(): EstadoDependencia
    {
        $inicio = hrtime(true);

        try {
            /** @var Connection $conexion */
            $conexion = DB::connection('mongodb');
            $conexion->getClient()->selectDatabase('admin')->command(['ping' => 1]);
        } catch (Throwable $error) {
            // El detalle va al log, nunca a la respuesta (FR-005).
            Log::warning('La comprobación de MongoDB falló.', ['error' => $error->getMessage()]);

            return new EstadoDependencia(self::NOMBRE, self::ETIQUETA, Disponibilidad::NoDisponible, null);
        }

        $latenciaMs = intdiv(hrtime(true) - $inicio, 1_000_000);

        return new EstadoDependencia(self::NOMBRE, self::ETIQUETA, Disponibilidad::Operativa, $latenciaMs);
    }
}
