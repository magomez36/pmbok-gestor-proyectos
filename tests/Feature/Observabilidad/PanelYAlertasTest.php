<?php

use App\Services\Observabilidad\RegistroMetricas;

// Spec 011: coherencia del panel y de las reglas con las métricas que publica la aplicación
// (contracts/panel-y-alertas.md; FR-024).

function panelAplicacion(): array
{
    $json = json_decode((string) file_get_contents(base_path('docker/grafana/paneles/pmbok-aplicacion.json')), true, flags: JSON_THROW_ON_ERROR);

    expect($json)->toBeArray();

    return $json;
}

/** @return list<string> nombres `pmbok_…` que aparecen en un texto */
function seriesMencionadas(string $texto): array
{
    preg_match_all('/\bpmbok_[a-z_]+/', $texto, $coincidencias);

    return array_values(array_unique($coincidencias[0]));
}

function serieExiste(string $serie): bool
{
    $base = preg_replace('/_(bucket|sum|count)$/', '', $serie);

    return in_array($serie, RegistroMetricas::SERIES, true) || in_array($base, RegistroMetricas::SERIES, true);
}

/**
 * Recorre el JSON y devuelve los valores de las claves pedidas.
 *
 * @return list<mixed>
 */
function valoresDeClave(array $datos, string $clave): array
{
    $valores = [];
    array_walk_recursive($datos, function ($valor, $nombre) use ($clave, &$valores) {
        if ($nombre === $clave) {
            $valores[] = $valor;
        }
    });

    return $valores;
}

it('es un panel válido con su uid, título y la variable del origen de datos', function () {
    $panel = panelAplicacion();

    expect($panel['uid'])->toBe('pmbok-aplicacion')
        ->and($panel['title'])->toBe('PMBOK · Aplicación')
        ->and($panel['time']['from'])->toBe('now-15m')
        ->and(collect($panel['templating']['list'])->firstWhere('name', 'datasource'))
        ->toMatchArray(['type' => 'datasource', 'query' => 'prometheus']);
});

it('tiene los 9 paneles del contrato', function () {
    expect(collect(panelAplicacion()['panels'])->pluck('title')->all())->toBe([
        'Latencia p95',
        'Tasa de errores (5xx)',
        'Peticiones por segundo',
        'Memoria',
        'Latencia p95 en el tiempo',
        'Peticiones por clase',
        'Tasa de errores en el tiempo',
        'Memoria frente al límite',
        'Versión',
    ]);
});

it('no fija el uid de ningún origen de datos', function () {
    $panel = panelAplicacion();
    $uids = [];
    array_walk_recursive($panel, function ($valor, $clave) use (&$uids) {
        if ($clave === 'uid' && is_string($valor)) {
            $uids[] = $valor;
        }
    });

    expect(array_values(array_diff(array_unique($uids), ['pmbok-aplicacion'])))->toBe(['${datasource}']);
});

it('solo consulta series que publica la aplicación', function () {
    $consultas = implode("\n", valoresDeClave(panelAplicacion(), 'expr'));
    $series = seriesMencionadas($consultas);

    expect($series)->not->toBeEmpty();
    foreach ($series as $serie) {
        expect(serieExiste($serie))->toBeTrue("El panel usa {$serie}, que la aplicación no publica");
    }
});

// Reglas de alerta de producción (contracts/panel-y-alertas.md → "Reglas de alerta"; FR-025).

function reglasDeAlerta(): string
{
    return (string) file_get_contents(base_path('docker/prometheus/alertas.yml'));
}

it('define el grupo de producción con las dos alertas del contrato', function () {
    $reglas = reglasDeAlerta();

    expect($reglas)
        ->toContain('- name: pmbok-produccion')
        ->toMatch('/- alert: PmbokTasaErroresAlta\b/')
        ->toMatch('/- alert: PmbokLatenciaP95Alta\b/')
        ->and(substr_count($reglas, 'for: 2m'))->toBe(2)
        ->and(substr_count($reglas, '>= 50'))->toBe(2);
});

it('las reglas solo usan series que publica la aplicación', function () {
    $series = seriesMencionadas(reglasDeAlerta());

    expect($series)->not->toBeEmpty();
    foreach ($series as $serie) {
        expect(serieExiste($serie))->toBeTrue("La regla usa {$serie}, que la aplicación no publica");
    }
});

it('Prometheus carga las reglas', function () {
    expect((string) file_get_contents(base_path('docker/prometheus/prometheus.yml')))
        ->toMatch('/rule_files:\s*\n\s*- alertas\.yml/');
});
