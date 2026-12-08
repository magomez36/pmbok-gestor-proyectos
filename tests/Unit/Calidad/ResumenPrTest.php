<?php

use App\Services\Calidad\AparicionMarca;
use App\Services\Calidad\IssueSonar;
use App\Services\Calidad\IssuesSonar;
use App\Services\Calidad\ResultadoPipeline;
use App\Services\Calidad\ResumenPr;
use App\Services\Observabilidad\MetricasPr;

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

// Spec 011 (research D-16; contracts/comandos.md → calidad:resumen-pr): reglas de alerta y monitoreo.

function metricasMonitoreo(array $cambios = []): MetricasPr
{
    return MetricasPr::desdeArray(array_replace_recursive([
        'version' => 1,
        'estado' => 'correcto',
        'motivo' => null,
        'ventana' => ['desde' => '2026-12-07T15:00:00Z', 'hasta' => '2026-12-07T15:01:10Z', 'segundos' => 70],
        'peticiones' => 1812,
        'metricas' => [
            'latencia_p95_ms' => ['valor' => 184.2, 'umbral' => 1000, 'comparacion' => '<=', 'resultado' => 'dentro'],
            'tasa_errores_pct' => ['valor' => 0.0, 'umbral' => 1, 'comparacion' => '<=', 'resultado' => 'dentro'],
            'peticiones_por_segundo' => ['valor' => 11.6, 'umbral' => null, 'comparacion' => null, 'resultado' => 'informativa'],
            'memoria_max_mb' => ['valor' => 143.5, 'umbral' => 512, 'comparacion' => '<=', 'resultado' => 'dentro'],
        ],
    ], $cambios)) ?? throw new LogicException('Datos de monitoreo de prueba no válidos');
}

it('añade las filas de reglas y monitoreo después de los issues de SonarQube', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'pasos' => ['issues' => 'success', 'reglas' => 'success', 'monitoreo' => 'failure', 'marcas' => 'success'],
        'issuesSonar' => new IssuesSonar(0, []),
    ]));

    expect($markdown)->toContain(
        "| Issues nuevos de SonarQube | ✅ 0 |\n| Reglas de alerta (promtool) | ✅ Correcto |\n| Monitoreo (Prometheus y Grafana) | ❌ Falló |\n| Marca de no verificado | ✅ Sin apariciones |"
    );
});

it('muestra los cuatro estados de la fila de monitoreo', function (?string $paso, string $texto) {
    $pasos = $paso === null ? [] : ['monitoreo' => $paso];

    expect((new ResumenPr)->generar(resultado(['pasos' => $pasos])))
        ->toContain("| Monitoreo (Prometheus y Grafana) | {$texto} |");
})->with([
    ['success', '✅ Correcto'],
    ['failure', '❌ Falló'],
    ['skipped', '⏭️ No ejecutado'],
    [null, '⚪ No disponible'],
]);

it('muestra la sección de monitoreo después del Quality Gate con la tabla y los enlaces', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'monitoreo' => metricasMonitoreo(),
        'enlaceCaptura' => 'https://github.com/o/r/actions/runs/1/artifacts/2',
        'enlaceEjecucion' => 'https://github.com/o/r/actions/runs/1',
    ]));

    expect($markdown)->toContain(implode("\n", [
        '**Quality Gate:** ✅ Aprobado · [Ver detalle en SonarQube Cloud](https://sonarcloud.io/dashboard?id=magomez36_pmbok-gestor-proyectos&pullRequest=7)',
        '',
        '### Monitoreo del entorno temporal',
        '',
        '| Métrica | Valor | Umbral | Resultado |',
        '|---|---|---|---|',
        '| Latencia p95 | 184,2 ms | ≤ 1.000 ms | ✅ Dentro |',
        '| Tasa de errores | 0,0 % | ≤ 1 % | ✅ Dentro |',
        '| Peticiones por segundo | 11,6 | — | ℹ️ Informativa |',
        '| Memoria máxima | 143,5 MB | ≤ 512 MB | ✅ Dentro |',
        '',
        '1.812 peticiones en 70 s · [Captura del panel de Grafana](https://github.com/o/r/actions/runs/1/artifacts/2) · [Ejecución del pipeline](https://github.com/o/r/actions/runs/1)',
    ]))->not->toContain('**Motivo:**');
});

it('marca las métricas fuera de umbral o no disponibles y muestra el motivo', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'monitoreo' => metricasMonitoreo([
            'estado' => 'sin_datos',
            'motivo' => 'Prometheus no devolvió datos de la memoria máxima',
            'metricas' => [
                'latencia_p95_ms' => ['valor' => 1250.5, 'resultado' => 'fuera'],
                'memoria_max_mb' => ['valor' => null, 'resultado' => 'no_disponible'],
            ],
        ]),
    ]));

    expect($markdown)
        ->toContain('| Latencia p95 | 1.250,5 ms | ≤ 1.000 ms | ❌ Fuera |')
        ->toContain('| Memoria máxima | no disponible | ≤ 512 MB | ⚪ No disponible |')
        ->toContain('**Motivo:** Prometheus no devolvió datos de la memoria máxima')
        ->toContain('1.812 peticiones en 70 s · Captura del panel no disponible');
});

it('indica que el monitoreo no está disponible si no hay JSON', function () {
    $markdown = (new ResumenPr)->generar(resultado(['enlaceEjecucion' => 'https://github.com/o/r/actions/runs/1']));

    expect($markdown)
        ->toContain("### Monitoreo del entorno temporal\n\nMonitoreo no disponible: el entorno temporal no se ejecutó o no arrancó. Revisa la ejecución. · [Ejecución del pipeline](https://github.com/o/r/actions/runs/1)")
        ->not->toContain('| Métrica |');
});

it('no enlaza la ejecución si no se indica', function () {
    expect((new ResumenPr)->generar(resultado()))
        ->toContain("Monitoreo no disponible: el entorno temporal no se ejecutó o no arrancó. Revisa la ejecución.\n")
        ->not->toContain('[Ejecución del pipeline]');
});

it('indica que las peticiones no están disponibles si Prometheus no respondió', function () {
    expect((new ResumenPr)->generar(resultado(['monitoreo' => metricasMonitoreo(['estado' => 'sin_datos', 'motivo' => 'Prometheus no respondió', 'peticiones' => null])])))
        ->toContain('**Motivo:** Prometheus no respondió')
        ->toContain('Peticiones no disponibles en 70 s · Captura del panel no disponible');
});

it('explica qué paso falló si el entorno temporal no llegó a dar métricas', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'motivoMonitoreo' => 'el entorno temporal no arrancó a tiempo',
        'enlaceEjecucion' => 'https://github.com/o/r/actions/runs/1',
    ]));

    expect($markdown)
        ->toContain("### Monitoreo del entorno temporal\n\nMonitoreo no disponible: el entorno temporal no arrancó a tiempo. Revisa la ejecución. · [Ejecución del pipeline](https://github.com/o/r/actions/runs/1)")
        ->not->toContain('no se ejecutó o no arrancó');
});

it('añade al motivo de las métricas el paso que falló aunque las métricas estén dentro de umbral', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'monitoreo' => metricasMonitoreo(),
        'motivoMonitoreo' => 'la prueba de carga (k6) falló: no terminó o menos del 95 % de sus comprobaciones fueron correctas',
    ]));

    expect($markdown)
        ->toContain('| Latencia p95 | 184,2 ms | ≤ 1.000 ms | ✅ Dentro |')
        ->toContain('**Motivo:** La prueba de carga (k6) falló: no terminó o menos del 95 % de sus comprobaciones fueron correctas');
});

it('une el motivo de las métricas y el del paso que falló', function () {
    $markdown = (new ResumenPr)->generar(resultado([
        'monitoreo' => metricasMonitoreo(['estado' => 'fuera_de_umbral', 'motivo' => 'La latencia p95 supera el umbral']),
        'motivoMonitoreo' => 'la prueba de carga (k6) falló',
    ]));

    expect($markdown)->toContain('**Motivo:** La latencia p95 supera el umbral; la prueba de carga (k6) falló');
});
