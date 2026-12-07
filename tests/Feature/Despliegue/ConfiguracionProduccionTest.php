<?php

use Illuminate\Support\Facades\Route;

// Spec 011: configuración necesaria para el entorno desplegado (data-model.md §3; research D-24, D-27).

/**
 * Evalúa un archivo de configuración con unas variables de entorno concretas.
 *
 * @param  array<string, string>  $variables
 * @return array<string, mixed>
 */
function configuracionCon(string $archivo, array $variables): array
{
    foreach ($variables as $nombre => $valor) {
        $_SERVER[$nombre] = $_ENV[$nombre] = $valor;
    }

    try {
        return require config_path($archivo);
    } finally {
        foreach (array_keys($variables) as $nombre) {
            unset($_SERVER[$nombre], $_ENV[$nombre]);
        }
    }
}

it('usa DB_URI como cadena de conexión de MongoDB (Atlas)', function () {
    $uri = 'mongodb+srv://usuario:clave@cluster0.ejemplo.mongodb.net/?retryWrites=true';

    $config = configuracionCon('database.php', ['DB_URI' => $uri]);

    expect($config['connections']['mongodb']['dsn'])->toBe($uri);
});

it('no define dsn cuando no hay DB_URI (entorno local)', function () {
    $config = configuracionCon('database.php', []);

    expect($config['connections']['mongodb']['dsn'] ?? null)->toBeNull();
});

it('confía en el proxy de Render para saber que la petición llegó por HTTPS', function () {
    Route::get('/_prueba/esquema', fn () => request()->getScheme().'|'.url('/proyectos'));

    $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'pmbok.onrender.com', 'X-Forwarded-Port' => '443'])
        ->get('/_prueba/esquema')
        ->assertOk()
        ->assertSeeText('https|https://pmbok.onrender.com/proyectos');
});

it('define la configuración de observabilidad con sus valores por defecto', function () {
    $config = configuracionCon('observabilidad.php', []);

    expect($config['metricas']['token'])->toBeNull()
        ->and($config['metricas']['almacen'])->toBe('auto')
        ->and($config['metricas']['prefijo_apcu'])->toBe('pmbok')
        ->and($config['memoria_limite_mb'])->toBe(0)
        ->and($config['umbrales_pr'])->toBe([
            'latencia_p95_ms' => 1000,
            'tasa_errores_pct' => 1,
            'memoria_max_mb' => 512,
        ]);
});

it('lee el token, el almacén y el límite de memoria del entorno', function () {
    $config = configuracionCon('observabilidad.php', [
        'METRICAS_TOKEN' => 'token-de-prueba',
        'METRICAS_ALMACEN' => 'memoria',
        'APP_MEMORIA_LIMITE_MB' => '512',
    ]);

    expect($config['metricas']['token'])->toBe('token-de-prueba')
        ->and($config['metricas']['almacen'])->toBe('memoria')
        ->and($config['memoria_limite_mb'])->toBe(512);
});

it('define la demostración desplegada desactivada por defecto', function () {
    $config = configuracionCon('despliegue.php', []);

    expect($config['demostracion'])->toBe([
        'habilitada' => false,
        'contrasena' => null,
        'longitud_minima' => 12,
    ]);
});

it('activa la demostración desplegada con DEMO_HABILITADA y DEMO_CONTRASENA', function () {
    $config = configuracionCon('despliegue.php', [
        'DEMO_HABILITADA' => 'true',
        'DEMO_CONTRASENA' => 'una-contrasena-larga',
    ]);

    expect($config['demostracion']['habilitada'])->toBeTrue()
        ->and($config['demostracion']['contrasena'])->toBe('una-contrasena-larga');
});
