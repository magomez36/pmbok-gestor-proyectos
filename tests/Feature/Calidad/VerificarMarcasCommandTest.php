<?php

use Illuminate\Support\Facades\Process;
use Tests\Support\DiffsDePrueba;

function guardarDiff(string $contenido): string
{
    $ruta = tempnam(sys_get_temp_dir(), 'diff');
    file_put_contents($ruta, $contenido);

    return $ruta;
}

afterEach(fn () => putenv('GITHUB_ACTIONS'));

it('termina con 0 si no hay marcas', function () {
    $this->artisan('calidad:verificar-marcas', ['--diff' => guardarDiff(DiffsDePrueba::archivoNuevo('app/A.php', 'limpio'))])
        ->expectsOutputToContain('No hay marcas de no verificado en las líneas añadidas.')
        ->assertExitCode(0);
});

it('termina con 1 y lista ruta:línea si hay marcas', function () {
    $diff = DiffsDePrueba::archivo('app/A.php', [' x', '+falta '.DiffsDePrueba::MARCA], 4);

    $this->artisan('calidad:verificar-marcas', ['--diff' => guardarDiff($diff)])
        ->expectsOutputToContain('app/A.php:5: falta '.DiffsDePrueba::MARCA)
        ->expectsOutputToContain('1 aparición')
        ->assertExitCode(1);
});

it('emite anotaciones de GitHub Actions', function () {
    putenv('GITHUB_ACTIONS=true');
    $diff = DiffsDePrueba::archivoNuevo('app/A.php', DiffsDePrueba::MARCA);

    $this->artisan('calidad:verificar-marcas', ['--diff' => guardarDiff($diff)])
        ->expectsOutputToContain('::error file=app/A.php,line=1::')
        ->assertExitCode(1);
});

it('escribe el resultado en JSON', function () {
    $json = sys_get_temp_dir().'/marcas-'.uniqid().'.json';
    $diff = DiffsDePrueba::archivoNuevo('app/A.php', 'a', DiffsDePrueba::MARCA);

    $this->artisan('calidad:verificar-marcas', ['--diff' => guardarDiff($diff), '--json' => $json])->assertExitCode(1);

    expect(json_decode((string) file_get_contents($json), true))->toBe([
        'total' => 1,
        'apariciones' => [['archivo' => 'app/A.php', 'linea' => 2, 'texto' => DiffsDePrueba::MARCA]],
    ]);
});

it('termina con 2 si el diff no existe o es ilegible', function () {
    $this->artisan('calidad:verificar-marcas', ['--diff' => '/no/existe.diff'])->assertExitCode(2);
    $this->artisan('calidad:verificar-marcas', ['--diff' => guardarDiff("basura\n")])->assertExitCode(2);
});

it('usa git diff contra la base indicada si no se pasa --diff', function () {
    Process::fake([
        '*' => Process::result(output: DiffsDePrueba::archivoNuevo('app/A.php', DiffsDePrueba::MARCA)),
    ]);

    $this->artisan('calidad:verificar-marcas', ['--base' => 'origin/main'])->assertExitCode(1);

    Process::assertRan(fn ($proceso) => $proceso->command === ['git', '-c', 'core.quotePath=false', 'diff', '--unified=0', '--no-color', '--no-ext-diff', 'origin/main...HEAD']);
});

it('termina con 2 si git falla', function () {
    Process::fake(['*' => Process::result(errorOutput: 'fatal: bad revision', exitCode: 128)]);

    $this->artisan('calidad:verificar-marcas', ['--base' => 'no-existe'])
        ->expectsOutputToContain('fatal: bad revision')
        ->assertExitCode(2);
});
