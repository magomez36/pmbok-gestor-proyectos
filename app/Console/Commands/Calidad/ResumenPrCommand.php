<?php

namespace App\Console\Commands\Calidad;

use App\Services\Calidad\AparicionMarca;
use App\Services\Calidad\LectorClover;
use App\Services\Calidad\LectorJson;
use App\Services\Calidad\LectorJunit;
use App\Services\Calidad\LectorMonitoreo;
use App\Services\Calidad\LectorSonar;
use App\Services\Calidad\ResultadoPipeline;
use App\Services\Calidad\ResumenPr;
use Illuminate\Console\Command;

/**
 * Genera el comentario del PR (contracts/comandos-calidad.md).
 * Siempre termina con 0 si pudo escribir la salida, para no impedir que se publique.
 */
class ResumenPrCommand extends Command
{
    protected $signature = 'calidad:resumen-pr
        {--salida= : Archivo Markdown de salida}
        {--junit=build/logs/junit.xml : Informe JUnit}
        {--clover=build/coverage/clover.xml : Informe de cobertura Clover}
        {--sonar=build/sonar/resumen.json : Resumen de SonarQube Cloud}
        {--marcas=build/marcas.json : Resultado de calidad:verificar-marcas}
        {--paso-pint= : Resultado del paso de Pint}
        {--paso-larastan= : Resultado del paso de Larastan}
        {--paso-estilos= : Resultado del paso de colores del sistema de diseño}
        {--paso-tests= : Resultado del paso de tests}
        {--paso-sonar= : Resultado del paso de SonarQube}
        {--paso-issues= : Resultado del paso de issues nuevos de SonarQube}
        {--paso-reglas= : Resultado del paso de las reglas de alerta (promtool)}
        {--paso-monitoreo= : Resultado del paso de monitoreo del entorno temporal}
        {--paso-marcas= : Resultado del paso de marcas}
        {--monitoreo= : JSON de observabilidad:metricas-pr}
        {--enlace-captura= : URL del artefacto con la captura del panel}
        {--enlace-ejecucion= : URL de la ejecución del workflow}
        {--motivo-monitoreo= : Primer paso del monitoreo que falló, si lo hubo}
        {--pr= : Número del PR}
        {--proyecto-sonar=magomez36_pmbok-gestor-proyectos : Clave del proyecto en SonarQube Cloud}';

    protected $description = 'Genera el Markdown del comentario de resultados del pipeline en el PR';

    public function handle(
        LectorJunit $junit,
        LectorClover $clover,
        LectorSonar $sonar,
        LectorMonitoreo $monitoreo,
        ResumenPr $resumen,
    ): int {
        $salida = $this->opcion('salida');

        if ($salida === null) {
            $this->error('Falta la opción --salida.');

            return 2;
        }

        $datosSonar = $sonar->leer($this->opcion('sonar'));

        $resultado = new ResultadoPipeline(
            pasos: $this->pasos(),
            tests: $junit->leer($this->opcion('junit')),
            coberturaGlobal: $clover->leer($this->opcion('clover')),
            coberturaCodigoNuevo: $datosSonar['coberturaCodigoNuevo'],
            qualityGate: $datosSonar['qualityGate'],
            enlaceSonar: $this->enlaceSonar(),
            marcas: $this->marcas(),
            issuesSonar: $sonar->issues($this->opcion('sonar')),
            enlaceIssues: $this->enlaceIssues(),
            monitoreo: $monitoreo->leer($this->opcion('monitoreo')),
            enlaceCaptura: $this->opcion('enlace-captura'),
            enlaceEjecucion: $this->opcion('enlace-ejecucion'),
            motivoMonitoreo: $this->opcion('motivo-monitoreo'),
        );

        if (@file_put_contents($salida, $resumen->generar($resultado)) === false) {
            $this->error("No se pudo escribir {$salida}.");

            return 2;
        }

        $this->info("Resumen escrito en {$salida}.");

        return 0;
    }

    private function opcion(string $nombre): ?string
    {
        $valor = $this->option($nombre);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }

    /**
     * @return array<string, string>
     */
    private function pasos(): array
    {
        $pasos = [];

        foreach (array_keys(ResumenPr::PASOS) as $paso) {
            $valor = $this->opcion("paso-{$paso}");
            if ($valor !== null) {
                $pasos[$paso] = $valor;
            }
        }

        return $pasos;
    }

    private function enlaceSonar(): ?string
    {
        $pr = $this->opcion('pr');
        $proyecto = $this->opcion('proyecto-sonar');

        if ($pr === null || $proyecto === null) {
            return null;
        }

        return 'https://sonarcloud.io/dashboard?'.http_build_query(['id' => $proyecto, 'pullRequest' => $pr]);
    }

    private function enlaceIssues(): ?string
    {
        $pr = $this->opcion('pr');
        $proyecto = $this->opcion('proyecto-sonar');

        if ($pr === null || $proyecto === null) {
            return null;
        }

        return 'https://sonarcloud.io/project/issues?'.http_build_query(['id' => $proyecto, 'pullRequest' => $pr, 'resolved' => 'false']);
    }

    /**
     * @return list<AparicionMarca>
     */
    private function marcas(): array
    {
        $apariciones = LectorJson::cargar($this->opcion('marcas'))['apariciones'] ?? [];

        if (! is_array($apariciones)) {
            return [];
        }

        $marcas = [];
        foreach ($apariciones as $aparicion) {
            if (is_array($aparicion) && isset($aparicion['archivo'], $aparicion['linea'])) {
                $marcas[] = new AparicionMarca(
                    (string) $aparicion['archivo'],
                    (int) $aparicion['linea'],
                    (string) ($aparicion['texto'] ?? ''),
                );
            }
        }

        return $marcas;
    }
}
