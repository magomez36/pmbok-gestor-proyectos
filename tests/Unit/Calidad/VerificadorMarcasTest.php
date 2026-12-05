<?php

use App\Services\Calidad\AparicionMarca;
use App\Services\Calidad\VerificadorMarcas;
use Tests\Support\DiffsDePrueba;

function apariciones(string $diff): array
{
    return array_map(
        fn (AparicionMarca $a) => [$a->archivo, $a->linea],
        (new VerificadorMarcas)->buscar($diff),
    );
}

it('detecta la marca en una línea añadida de código', function () {
    $diff = DiffsDePrueba::archivo('app/Uno.php', [' a', '+// '.DiffsDePrueba::MARCA.' falta probar']);

    expect(apariciones($diff))->toBe([['app/Uno.php', 2]]);
});

it('no distingue mayúsculas y admite espacios flexibles', function (string $marca) {
    expect(apariciones(DiffsDePrueba::archivoNuevo('app/Uno.php', "x {$marca} y")))->toBe([['app/Uno.php', 1]]);
})->with([
    'minúsculas' => [DiffsDePrueba::MARCA_MINUSCULAS],
    'espacios' => [DiffsDePrueba::MARCA_CON_ESPACIOS],
]);

it('ignora las líneas eliminadas y las de contexto', function () {
    $diff = DiffsDePrueba::archivo('app/Uno.php', ['-'.DiffsDePrueba::MARCA, ' '.DiffsDePrueba::MARCA, '+limpia']);

    expect(apariciones($diff))->toBe([]);
});

it('excluye las rutas de los documentos que definen la regla', function (string $ruta) {
    expect(apariciones(DiffsDePrueba::archivoNuevo($ruta, DiffsDePrueba::MARCA)))->toBe([]);
})->with([
    'AGENTS.md', 'CONTRIBUTING.md', 'plan.md', '.github/pull_request_template.md',
    'docs/trazabilidad.md', 'specs/001-base-y-ci/tasks.md',
    'CLAUDE.md', '.claude/agents/revisor-spec.md', '.specify/memory/constitution.md',
]);

it('no excluye rutas que solo se parecen a las exclusiones', function (string $ruta) {
    expect(apariciones(DiffsDePrueba::archivoNuevo($ruta, DiffsDePrueba::MARCA)))->toBe([[$ruta, 1]]);
})->with([
    'specs/002-usuarios-roles/tasks.md', 'app/docs/Nota.php', 'otro/plan.md', 'README.md', 'docsx/a.md',
    '.specify/templates/plan-template.md',
]);

it('no coincide con su propio patrón escrito en el código', function () {
    $linea = "    private const PATRON = '/\\[\\s*NO\\s+VERIFICADO\\s*\\]/iu';";

    expect(apariciones(DiffsDePrueba::archivoNuevo('app/Uno.php', $linea)))->toBe([]);
});

it('recorta el texto de la aparición a 200 caracteres', function () {
    $diff = DiffsDePrueba::archivoNuevo('app/Uno.php', DiffsDePrueba::MARCA.str_repeat('x', 300));

    $texto = (new VerificadorMarcas)->buscar($diff)[0]->texto;

    expect(mb_strlen($texto))->toBe(200);
});

it('expone las exclusiones como única fuente', function () {
    expect(VerificadorMarcas::EXCLUSIONES)->toBe([
        'AGENTS.md', 'CONTRIBUTING.md', 'plan.md', 'CLAUDE.md', '.github/', 'docs/', 'specs/001-base-y-ci/',
        '.claude/', '.specify/memory/',
    ]);
});
