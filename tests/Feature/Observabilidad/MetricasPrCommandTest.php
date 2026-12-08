<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Testing\PendingCommand;

// Spec 011: `observabilidad:metricas-pr` (contracts/comandos.md; data-model.md §2).

beforeEach(function () {
    $this->salida = sys_get_temp_dir().'/metricas-'.uniqid().'/metricas.json';
});

afterEach(function () {
    @unlink($this->salida);
    @rmdir(dirname($this->salida));
});

/** @param  array<string, string>  $valores  peticiones, p95, errores, rps y memoria */
function prometheusDelComando(array $valores): void
{
    Http::fake(function ($peticion) use ($valores) {
        $consulta = (string) $peticion['query'];
        $clave = match (true) {
            str_starts_with($consulta, 'histogram_quantile') => 'p95',
            str_contains($consulta, 'clase="5xx"') => 'errores',
            str_starts_with($consulta, 'max(') => 'memoria',
            str_contains($consulta, ') / ') => 'rps',
            default => 'peticiones',
        };

        return Http::response(['status' => 'success', 'data' => ['resultType' => 'vector', 'result' => [
            ['metric' => [], 'value' => [1796606480, $valores[$clave]]],
        ]]]);
    });
}

function ejecutarMetricasPr(string $salida): PendingCommand
{
    return test()->artisan('observabilidad:metricas-pr', [
        '--prometheus' => 'http://127.0.0.1:9090',
        '--desde' => '1796606400',
        '--hasta' => '1796606460',
        '--salida' => $salida,
    ]);
}

it('escribe el JSON del contrato y termina con 0 si todo está dentro', function () {
    prometheusDelComando(['peticiones' => '812', 'p95' => '0.1842', 'errores' => '0', 'rps' => '11.6', 'memoria' => '150470656']);

    ejecutarMetricasPr($this->salida)
        ->expectsOutputToContain('Latencia p95')
        ->assertExitCode(0);

    $json = json_decode((string) file_get_contents($this->salida), true);

    expect($json)->toHaveKeys(['version', 'estado', 'motivo', 'ventana', 'peticiones', 'metricas'])
        ->and($json['version'])->toBe(1)
        ->and($json['estado'])->toBe('correcto')
        ->and($json['ventana'])->toBe(['desde' => '2026-12-07T01:20:00Z', 'hasta' => '2026-12-07T01:21:10Z', 'segundos' => 70])
        ->and($json['peticiones'])->toBe(812)
        ->and(array_keys($json['metricas']))->toBe(['latencia_p95_ms', 'tasa_errores_pct', 'peticiones_por_segundo', 'memoria_max_mb'])
        ->and((string) file_get_contents($this->salida))->toContain('"valor": 0.0');
});

it('termina con 1 y escribe el JSON si algo queda fuera de umbral', function () {
    prometheusDelComando(['peticiones' => '812', 'p95' => '3', 'errores' => '0', 'rps' => '11.6', 'memoria' => '150470656']);

    ejecutarMetricasPr($this->salida)->assertExitCode(1);

    expect(json_decode((string) file_get_contents($this->salida), true)['estado'])->toBe('fuera_de_umbral');
});

it('termina con 1 y escribe el JSON si no hay datos', function () {
    prometheusDelComando(['peticiones' => '0', 'p95' => 'NaN', 'errores' => 'NaN', 'rps' => '0', 'memoria' => '150470656']);

    ejecutarMetricasPr($this->salida)
        ->expectsOutputToContain('La prueba de carga no generó peticiones')
        ->assertExitCode(1);

    expect(json_decode((string) file_get_contents($this->salida), true)['estado'])->toBe('sin_datos');
});

it('termina con 2 si faltan opciones o no son válidas', function (array $opciones) {
    Http::fake();

    $this->artisan('observabilidad:metricas-pr', $opciones)->assertExitCode(2);

    Http::assertNothingSent();
})->with([
    'sin opciones' => [[]],
    'sin prometheus' => [['--desde' => '1', '--hasta' => '2']],
    'desde no numérico' => [['--prometheus' => 'http://p', '--desde' => 'ayer', '--hasta' => '2']],
    'hasta antes de desde' => [['--prometheus' => 'http://p', '--desde' => '10', '--hasta' => '5']],
]);

it('termina con 2 si no puede escribir la salida', function () {
    prometheusDelComando(['peticiones' => '812', 'p95' => '0.1842', 'errores' => '0', 'rps' => '11.6', 'memoria' => '150470656']);
    $archivo = tempnam(sys_get_temp_dir(), 'ocupado');

    // La carpeta de salida es un archivo: no se puede crear.
    ejecutarMetricasPr($archivo.'/metricas.json')->assertExitCode(2);

    @unlink($archivo);
});
