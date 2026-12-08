<?php

$fixtures = dirname(__DIR__, 2).'/Fixtures/Calidad';

beforeEach(function () {
    $this->salida = sys_get_temp_dir().'/resumen-'.uniqid().'.md';
});

afterEach(fn () => @unlink($this->salida));

it('escribe el comentario con los datos de todos los informes', function () use ($fixtures) {
    $marcas = tempnam(sys_get_temp_dir(), 'marcas');
    file_put_contents($marcas, json_encode(['total' => 1, 'apariciones' => [['archivo' => 'app/X.php', 'linea' => 12, 'texto' => 't']]]));

    $this->artisan('calidad:resumen-pr', [
        '--salida' => $this->salida,
        '--junit' => $fixtures.'/junit-ok.xml',
        '--clover' => $fixtures.'/clover.xml',
        '--sonar' => $fixtures.'/sonar-ok.json',
        '--marcas' => $marcas,
        '--paso-pint' => 'success',
        '--paso-larastan' => 'success',
        '--paso-estilos' => 'success',
        '--paso-tests' => 'success',
        '--paso-sonar' => 'success',
        '--paso-marcas' => 'failure',
        '--pr' => '7',
        '--proyecto-sonar' => 'magomez36_pmbok-gestor-proyectos',
    ])->assertExitCode(0);

    expect(file_get_contents($this->salida))
        ->toContain('| Colores del sistema de diseño | ✅ Correcto |')
        ->toContain('**Tests:** 10 en total · 10 superados · 0 fallidos · 0 omitidos')
        ->toContain('**Cobertura global:** 86,4 %')
        ->toContain('**Cobertura del código nuevo:** 91,3 %')
        ->toContain('[Ver detalle en SonarQube Cloud](https://sonarcloud.io/dashboard?id=magomez36_pmbok-gestor-proyectos&pullRequest=7)')
        ->toContain('- `app/X.php:12`');
});

it('no falla si faltan los informes y los marca como no disponibles', function () {
    $this->artisan('calidad:resumen-pr', [
        '--salida' => $this->salida,
        '--junit' => '/no/existe.xml',
        '--clover' => '/no/existe.xml',
        '--sonar' => '/no/existe.json',
        '--marcas' => '/no/existe.json',
        '--paso-tests' => 'failure',
    ])->assertExitCode(0);

    expect(file_get_contents($this->salida))
        ->toContain('| Tests (Pest) | ❌ Falló |')
        ->toContain('| Formato (Pint) | ⚪ No disponible |')
        ->toContain('**Cobertura global:** no disponible')
        ->not->toContain('Ver detalle');
});

it('ignora un JSON de marcas mal formado', function () {
    $marcas = tempnam(sys_get_temp_dir(), 'marcas');
    file_put_contents($marcas, '{roto');

    $this->artisan('calidad:resumen-pr', ['--salida' => $this->salida, '--marcas' => $marcas])->assertExitCode(0);

    expect(file_get_contents($this->salida))->not->toContain('<details>');
});

it('termina con código 2 si no puede escribir la salida', function () {
    $this->artisan('calidad:resumen-pr', ['--salida' => '/no/existe/dir/resumen.md'])->assertExitCode(2);
});

it('exige la opción --salida', function () {
    $this->artisan('calidad:resumen-pr')->assertExitCode(2);
});

it('incluye los issues nuevos de SonarQube con --paso-issues y el enlace del PR', function () use ($fixtures) {
    $this->artisan('calidad:resumen-pr', [
        '--salida' => $this->salida,
        '--sonar' => $fixtures.'/sonar-issues-varios.json',
        '--paso-issues' => 'failure',
        '--pr' => '7',
        '--proyecto-sonar' => 'magomez36_pmbok-gestor-proyectos',
    ])->assertExitCode(0);

    expect(file_get_contents($this->salida))
        ->toContain('| Issues nuevos de SonarQube | ❌ 3 |')
        ->toContain('- **CRITICAL** Define a constant instead of duplicating this literal "fase" 4 times. (`app/Services/Portafolio/MotorFases.php:42`)')
        ->toContain('(https://sonarcloud.io/project/issues?id=magomez36_pmbok-gestor-proyectos&pullRequest=7&resolved=false)');
});

// Spec 011 (contracts/comandos.md → calidad:resumen-pr): opciones del monitoreo y de las reglas.

it('incluye el monitoreo, las reglas y los enlaces de la captura y la ejecución', function () {
    $monitoreo = tempnam(sys_get_temp_dir(), 'monitoreo');
    file_put_contents($monitoreo, json_encode([
        'version' => 1,
        'estado' => 'correcto',
        'motivo' => null,
        'ventana' => ['desde' => '2026-12-07T15:00:00Z', 'hasta' => '2026-12-07T15:01:10Z', 'segundos' => 70],
        'peticiones' => 812,
        'metricas' => [
            'latencia_p95_ms' => ['valor' => 184.2, 'umbral' => 1000, 'comparacion' => '<=', 'resultado' => 'dentro'],
            'tasa_errores_pct' => ['valor' => 0.0, 'umbral' => 1, 'comparacion' => '<=', 'resultado' => 'dentro'],
            'peticiones_por_segundo' => ['valor' => 11.6, 'umbral' => null, 'comparacion' => null, 'resultado' => 'informativa'],
            'memoria_max_mb' => ['valor' => 143.5, 'umbral' => 512, 'comparacion' => '<=', 'resultado' => 'dentro'],
        ],
    ]));

    $this->artisan('calidad:resumen-pr', [
        '--salida' => $this->salida,
        '--monitoreo' => $monitoreo,
        '--paso-reglas' => 'success',
        '--paso-monitoreo' => 'success',
        '--enlace-captura' => 'https://github.com/o/r/actions/runs/1/artifacts/2',
        '--enlace-ejecucion' => 'https://github.com/o/r/actions/runs/1',
    ])->assertExitCode(0);

    expect(file_get_contents($this->salida))
        ->toContain('| Reglas de alerta (promtool) | ✅ Correcto |')
        ->toContain('| Monitoreo (Prometheus y Grafana) | ✅ Correcto |')
        ->toContain('| Latencia p95 | 184,2 ms | ≤ 1.000 ms | ✅ Dentro |')
        ->toContain('812 peticiones en 70 s · [Captura del panel de Grafana](https://github.com/o/r/actions/runs/1/artifacts/2) · [Ejecución del pipeline](https://github.com/o/r/actions/runs/1)');

    @unlink($monitoreo);
});

it('indica que no hay monitoreo si falta el JSON', function () {
    $this->artisan('calidad:resumen-pr', [
        '--salida' => $this->salida,
        '--monitoreo' => '/no/existe/metricas.json',
        '--paso-monitoreo' => 'skipped',
    ])->assertExitCode(0);

    expect(file_get_contents($this->salida))
        ->toContain('| Monitoreo (Prometheus y Grafana) | ⏭️ No ejecutado |')
        ->toContain('Monitoreo no disponible: el entorno temporal no se ejecutó o no arrancó.');
});

it('muestra el motivo del fallo del monitoreo que le pasa el pipeline', function () {
    $this->artisan('calidad:resumen-pr', [
        '--salida' => $this->salida,
        '--monitoreo' => '/no/existe/metricas.json',
        '--paso-monitoreo' => 'failure',
        '--motivo-monitoreo' => 'no se pudo construir la imagen de producción',
    ])->assertExitCode(0);

    expect(file_get_contents($this->salida))
        ->toContain('Monitoreo no disponible: no se pudo construir la imagen de producción. Revisa la ejecución.');
});
