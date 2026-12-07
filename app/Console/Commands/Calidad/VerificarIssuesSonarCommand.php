<?php

namespace App\Console\Commands\Calidad;

use App\Services\Calidad\LectorSonar;
use Illuminate\Console\Command;

/**
 * Falla si SonarQube Cloud encontró algún issue nuevo en el PR, de cualquier severidad o tipo, o si no
 * se pudo leer el dato (falla cerrado). Spec 003, research D-24: "0 issues nuevos de SonarQube" es
 * parte de la Definición de Terminado.
 */
class VerificarIssuesSonarCommand extends Command
{
    protected $signature = 'calidad:verificar-issues-sonar
        {--sonar=build/sonar/resumen.json : Resumen de SonarQube Cloud con la clave issues}';

    protected $description = 'Falla si SonarQube Cloud encontró issues nuevos en el PR';

    public function handle(LectorSonar $sonar): int
    {
        $ruta = $this->option('sonar');
        $issues = $sonar->issues(is_string($ruta) ? $ruta : null);

        if ($issues === null) {
            $this->error('No se pudo leer el número de issues nuevos de SonarQube en '.(is_string($ruta) ? $ruta : '(sin ruta)').': el paso falla para no aprobar sin el dato.');

            return self::FAILURE;
        }

        if ($issues->total === 0) {
            $this->info('SonarQube no encontró issues nuevos.');

            return self::SUCCESS;
        }

        $this->error("SonarQube encontró {$issues->total} ".($issues->total === 1 ? 'issue nuevo' : 'issues nuevos').'; corrígelos antes de integrar:');
        foreach ($issues->lista as $issue) {
            $this->line("  {$issue->severidad} {$issue->ubicacion()}: {$issue->mensaje}");
        }

        return self::FAILURE;
    }
}
