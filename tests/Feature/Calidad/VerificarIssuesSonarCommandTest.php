<?php

// Spec 003 (research D-24): el paso "Issues nuevos de SonarQube" falla con cualquier issue nuevo o sin datos.

$fixtures = dirname(__DIR__, 2).'/Fixtures/Calidad';

it('termina con 0 si no hay issues nuevos', function () use ($fixtures) {
    $this->artisan('calidad:verificar-issues-sonar', ['--sonar' => $fixtures.'/sonar-issues-ninguno.json'])
        ->expectsOutputToContain('SonarQube no encontró issues nuevos.')
        ->assertExitCode(0);
});

it('termina con 1 y lista los issues si hay alguno', function () use ($fixtures) {
    $this->artisan('calidad:verificar-issues-sonar', ['--sonar' => $fixtures.'/sonar-issues-varios.json'])
        ->expectsOutputToContain('SonarQube encontró 3 issues nuevos')
        ->expectsOutputToContain('CRITICAL app/Services/Portafolio/MotorFases.php:42')
        ->assertExitCode(1);
});

it('termina con 1 si no hay datos de issues, para no aprobar a ciegas', function (string $archivo) use ($fixtures) {
    $this->artisan('calidad:verificar-issues-sonar', ['--sonar' => $fixtures.'/'.$archivo])
        ->expectsOutputToContain('No se pudo leer el número de issues nuevos de SonarQube')
        ->assertExitCode(1);
})->with(['sonar-sin-issues-disponibles.json', 'sonar-ok.json', 'no-existe.json']);
