<?php

namespace App\Console\Commands\Calidad;

use App\Services\Calidad\AparicionMarca;
use App\Services\Calidad\VerificadorMarcas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;

/**
 * Falla si las líneas añadidas contienen la marca de no verificado
 * (contracts/comandos-calidad.md). Códigos: 0 sin marcas, 1 con marcas, 2 error de uso.
 */
class VerificarMarcasCommand extends Command
{
    protected $signature = 'calidad:verificar-marcas
        {--diff= : Archivo con un diff unificado (en lugar de git)}
        {--base=origin/main : Referencia de git contra la que comparar}
        {--json= : Ruta donde escribir el resultado en JSON}';

    protected $description = 'Busca la marca de no verificado en las líneas añadidas del diff';

    public function handle(VerificadorMarcas $verificador): int
    {
        $diff = $this->leerDiff();

        if ($diff === null) {
            return 2;
        }

        try {
            $apariciones = $verificador->buscar($diff);
        } catch (InvalidArgumentException $error) {
            $this->error('No se pudo interpretar el diff: '.$error->getMessage());

            return 2;
        }

        $this->escribirJson($apariciones);

        if ($apariciones === []) {
            $this->info('✔ No hay marcas de no verificado en las líneas añadidas.');

            return 0;
        }

        $enGithub = getenv('GITHUB_ACTIONS') === 'true';

        foreach ($apariciones as $aparicion) {
            $this->line("{$aparicion->archivo}:{$aparicion->linea}: {$aparicion->texto}");

            if ($enGithub) {
                $this->line("::error file={$aparicion->archivo},line={$aparicion->linea}::Marca de no verificado: compruébalo antes de integrar.");
            }
        }

        $total = count($apariciones);
        $this->error("✘ {$total} ".($total === 1 ? 'aparición' : 'apariciones').' de la marca de no verificado en las líneas añadidas.');

        return 1;
    }

    private function leerDiff(): ?string
    {
        $ruta = $this->option('diff');

        if (is_string($ruta) && $ruta !== '') {
            if (! is_file($ruta) || ! is_readable($ruta)) {
                $this->error("No se puede leer el diff {$ruta}.");

                return null;
            }

            return (string) file_get_contents($ruta);
        }

        $base = (string) $this->option('base');
        $resultado = Process::run(['git', '-c', 'core.quotePath=false', 'diff', '--unified=0', '--no-color', '--no-ext-diff', "{$base}...HEAD"]);

        if ($resultado->failed()) {
            $this->error("git diff contra {$base} falló: ".trim($resultado->errorOutput()));

            return null;
        }

        return $resultado->output();
    }

    /**
     * @param  list<AparicionMarca>  $apariciones
     */
    private function escribirJson(array $apariciones): void
    {
        $ruta = $this->option('json');

        if (! is_string($ruta) || $ruta === '') {
            return;
        }

        file_put_contents($ruta, json_encode([
            'total' => count($apariciones),
            'apariciones' => array_map(fn (AparicionMarca $a) => $a->toArray(), $apariciones),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
