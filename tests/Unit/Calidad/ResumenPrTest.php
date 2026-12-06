<?php

use App\Services\Calidad\AparicionMarca;
use App\Services\Calidad\IssueSonar;
use App\Services\Calidad\IssuesSonar;
use App\Services\Calidad\ResultadoPipeline;
use App\Services\Calidad\ResumenPr;

/**
 * @param  array<string, mixed>  $cambios
 */
function resultado(array $cambios = []): ResultadoPipeline
{
    $base = [
        'pasos' => ['pint' => 'success', 'larastan' => 'success', 'estilos' => 'success', 'tests' => 'success', 'sonar' => 'success', 'marcas' => 'success'],
        'tests' => ['total' => 42, 'superados' => 41, 'fallidos' => 1, 'omitidos' => 0],
        'coberturaGlobal' => 86.4,
        'coberturaCodigoNuevo' => 91.3,
        'qualityGate' => 'OK',
        'enlaceSonar' => 'https://sonarcloud.io/dashboard?id=magomez36_pmbok-gestor-proyectos&pullRequest=7',
        'marcas' => [],
    ];

    return new ResultadoPipeline(...array_merge($base, $cambios));
}

it('empieza por el marcador y el título', function () {
    $markdown = (new ResumenPr)->generar(resultado());

    expect($markdown)->toStartWith("<!-- pmbok-ci-resumen -->\n## Resultado del pipeline de calidad\n");
});

it('muestra la tabla de pasos con sus iconos', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'pasos' => ['pint' => 'success', 'larastan' => 'failure', 'estilos' => 'failure', 'tests' => 'skipped', 'sonar' => 'cancelled'],
    ]));

    expect($markdown)
        ->toContain("| Paso | Resultado |\n|---|---|\n")
        ->toContain('| Formato (Pint) | ✅ Correcto |')
        ->toContain('| Análisis estático (Larastan) | ❌ Falló |')
        ->toContain('| Colores del sistema de diseño | ❌ Falló |')
        ->toContain('| Tests (Pest) | ⏭️ No ejecutado |')
        ->toContain('| SonarQube Cloud | ⏭️ No ejecutado |')
        ->toContain('| Marca de no verificado | ⚪ No disponible |');
});

it('resume los tests y las coberturas con coma decimal', function () {
    $markdown = (new ResumenPr)->generar(resultado());

    expect($markdown)
        ->toContain('**Tests:** 42 en total · 41 superados · 1 fallido · 0 omitidos')
        ->toContain('**Cobertura global:** 86,4 %')
        ->toContain('**Cobertura del código nuevo:** 91,3 %');
});

it('muestra "no disponible" en lugar de cero cuando faltan datos', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'tests' => null, 'coberturaGlobal' => null, 'coberturaCodigoNuevo' => null, 'qualityGate' => 'NONE',
    ]));

    expect($markdown)
        ->toContain('**Tests:** no disponible')
        ->toContain('**Cobertura global:** no disponible')
        ->toContain('**Cobertura del código nuevo:** no disponible')
        ->toContain('**Quality Gate:** ⚪ No disponible')
        ->not->toContain('0,0 %');
});

it('enlaza el detalle de SonarQube Cloud con el estado del Quality Gate', function (string $estado, string $texto) {
    $markdown = (new ResumenPr)->generar(resultado(['qualityGate' => $estado]));

    expect($markdown)->toContain(
        "**Quality Gate:** {$texto} · [Ver detalle en SonarQube Cloud](https://sonarcloud.io/dashboard?id=magomez36_pmbok-gestor-proyectos&pullRequest=7)"
    );
})->with([
    ['OK', '✅ Aprobado'],
    ['ERROR', '❌ No aprobado'],
]);

it('omite el enlace si no hay número de PR', function () {
    expect((new ResumenPr)->generar(resultado(['enlaceSonar' => null])))
        ->toContain("**Quality Gate:** ✅ Aprobado\n")
        ->not->toContain('Ver detalle');
});

it('lista las apariciones de la marca en una sección desplegable', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'pasos' => ['marcas' => 'failure'],
        'marcas' => [new AparicionMarca('app/X.php', 12, 'texto'), new AparicionMarca('tests/Y.php', 3, 'otro')],
    ]));

    expect($markdown)
        ->toContain('| Marca de no verificado | ❌ 2 apariciones |')
        ->toContain("<details><summary>Apariciones de la marca (2)</summary>\n\n- `app/X.php:12`\n- `tests/Y.php:3`\n\n</details>");
});

it('no añade la sección de apariciones si no hay ninguna', function () {
    expect((new ResumenPr)->generar(resultado()))
        ->toContain('| Marca de no verificado | ✅ Sin apariciones |')
        ->not->toContain('<details>');
});

it('usa singular con una sola aparición', function () {
    expect((new ResumenPr)->generar(resultado([
        'pasos' => ['marcas' => 'failure'],
        'marcas' => [new AparicionMarca('app/X.php', 1, 't')],
    ])))->toContain('| Marca de no verificado | ❌ 1 aparición |');
});

// Spec 003 (research D-24): fila de issues nuevos de SonarQube.

it('muestra 0 issues nuevos de SonarQube como correcto', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'pasos' => ['issues' => 'success'],
        'issuesSonar' => new IssuesSonar(0, []),
    ]));

    expect($markdown)->toContain('| Issues nuevos de SonarQube | ✅ 0 |')
        ->not->toContain('<summary>Issues nuevos');
});

it('muestra los issues nuevos con la lista y el enlace a SonarQube Cloud', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'pasos' => ['issues' => 'failure'],
        'issuesSonar' => new IssuesSonar(3, [
            new IssueSonar('CRITICAL', 'Define a constant.', 'app/X.php', 42),
            new IssueSonar('MINOR', 'Anchors | must have content.', 'resources/views/y.blade.php', null),
        ]),
        'enlaceIssues' => 'https://sonarcloud.io/project/issues?id=p&pullRequest=7&resolved=false',
    ]));

    expect($markdown)->toContain('| Issues nuevos de SonarQube | ❌ 3 |')
        ->toContain('<details><summary>Issues nuevos de SonarQube (3)</summary>')
        ->toContain('- **CRITICAL** Define a constant. (`app/X.php:42`)')
        ->toContain('- **MINOR** Anchors | must have content. (`resources/views/y.blade.php`)')
        ->toContain('- … y 1 más')
        ->toContain('[Ver los issues del PR en SonarQube Cloud](https://sonarcloud.io/project/issues?id=p&pullRequest=7&resolved=false)');
});

it('muestra los issues como no disponibles o no ejecutados sin datos', function () {
    expect((new ResumenPr)->generar(resultado(['pasos' => ['issues' => 'failure']])))
        ->toContain('| Issues nuevos de SonarQube | ⚪ No disponible |')
        ->and((new ResumenPr)->generar(resultado(['pasos' => ['issues' => 'skipped']])))
        ->toContain('| Issues nuevos de SonarQube | ⏭️ No ejecutado |');
});
