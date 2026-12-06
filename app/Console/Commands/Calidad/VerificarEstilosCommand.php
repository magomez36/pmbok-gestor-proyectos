<?php

namespace App\Console\Commands\Calidad;

use App\Services\Calidad\InfraccionEstilo;
use App\Services\Calidad\VerificadorEstilos;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Falla si alguna vista Blade fuera de resources/views/components escribe colores a mano en lugar de usar
 * los tokens del sistema de diseño (docs/sistema-de-diseno.md → "Check del CI").
 * Códigos: 0 sin infracciones, 1 con infracciones, 2 error de uso.
 */
class VerificarEstilosCommand extends Command
{
    protected $signature = 'calidad:verificar-estilos
        {--ruta= : Directorio de vistas que se analiza (por defecto, resources/views)}
        {--json= : Ruta donde escribir el resultado en JSON}';

    protected $description = 'Busca colores literales y clases de la paleta por defecto de Tailwind en las vistas';

    public function handle(VerificadorEstilos $verificador): int
    {
        $ruta = $this->option('ruta');
        $ruta = is_string($ruta) && $ruta !== '' ? $ruta : resource_path('views');

        try {
            $infracciones = $verificador->analizarDirectorio($ruta, base_path());
        } catch (InvalidArgumentException $error) {
            $this->error($error->getMessage());

            return 2;
        }

        $this->escribirJson($infracciones);

        return $infracciones === [] ? $this->informarSinInfracciones() : $this->informarInfracciones($infracciones);
    }

    private function informarSinInfracciones(): int
    {
        $this->info('✔ Las vistas usan solo los tokens del sistema de diseño.');

        return 0;
    }

    /**
     * @param  non-empty-list<InfraccionEstilo>  $infracciones
     */
    private function informarInfracciones(array $infracciones): int
    {
        $enGithub = getenv('GITHUB_ACTIONS') === 'true';

        foreach ($infracciones as $infraccion) {
            $this->line("{$infraccion->archivo}:{$infraccion->linea}: {$infraccion->motivo()} → {$infraccion->fragmento}");

            if ($enGithub) {
                $this->line("::error file={$infraccion->archivo},line={$infraccion->linea}::{$infraccion->motivo()} ({$infraccion->fragmento}): usa un token del sistema de diseño (docs/sistema-de-diseno.md).");
            }
        }

        $total = count($infracciones);
        $this->error("✘ {$total} ".($total === 1 ? 'color escrito' : 'colores escritos').' a mano. Usa los tokens del sistema de diseño (docs/sistema-de-diseno.md).');

        return 1;
    }

    /**
     * @param  list<InfraccionEstilo>  $infracciones
     */
    private function escribirJson(array $infracciones): void
    {
        $ruta = $this->option('json');

        if (! is_string($ruta) || $ruta === '') {
            return;
        }

        file_put_contents($ruta, json_encode([
            'total' => count($infracciones),
            'infracciones' => array_map(fn (InfraccionEstilo $i) => $i->toArray(), $infracciones),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
