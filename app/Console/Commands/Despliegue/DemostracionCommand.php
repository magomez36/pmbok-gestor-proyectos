<?php

namespace App\Console\Commands\Despliegue;

use App\Services\Despliegue\DemostracionDesplegada;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Crea o repara los datos de demostración del entorno desplegado (spec 011, contracts/comandos.md).
 * Lo ejecuta el arranque de la imagen de producción, que sigue aunque termine con 1.
 */
class DemostracionCommand extends Command
{
    protected $signature = 'despliegue:demostracion';

    protected $description = 'Crea o repara los usuarios y proyectos de demostración del entorno desplegado';

    public function handle(DemostracionDesplegada $demostracion): int
    {
        try {
            $resultado = $demostracion->preparar();
        } catch (Throwable $error) {
            Log::error('No se pudieron preparar los datos de demostración.', ['exception' => $error]);
            $this->error('No se pudieron preparar los datos de demostración: '.$error->getMessage());

            return self::FAILURE;
        }

        if ($resultado->aplicada) {
            Log::info('Demostración preparada: '.$resultado->motivo);
            $this->info('Demostración preparada: '.$resultado->motivo);
        } elseif ($resultado->motivo === DemostracionDesplegada::DESACTIVADA) {
            Log::info($resultado->motivo);
            $this->line($resultado->motivo);
        } else {
            Log::warning($resultado->motivo);
            $this->warn($resultado->motivo);
        }

        return self::SUCCESS;
    }
}
