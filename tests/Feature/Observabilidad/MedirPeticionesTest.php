<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\EstadoDependencia;
use App\Services\Estado\VerificadorBaseDatos;
use App\Services\Observabilidad\LectorMemoria;
use App\Services\Observabilidad\RegistroMetricas;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Prometheus\Storage\Adapter;

// Spec 011: medición de las peticiones (contracts/metricas-http.md → "Medición de las peticiones";
// FR-001, FR-005, FR-006, FR-007; research D-08, D-10).

beforeEach(function () {
    app()->instance(VerificadorBaseDatos::class, new class implements VerificadorBaseDatos
    {
        public function verificar(): EstadoDependencia
        {
            return new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::Operativa, 1);
        }
    });
});

function metricasActuales(): string
{
    return app(RegistroMetricas::class)->exponer();
}

/** Número de series (líneas de datos, sin comentarios) de la exposición. */
function contarSeries(string $exposicion): int
{
    return count(array_filter(
        explode("\n", $exposicion),
        fn (string $linea) => $linea !== '' && ! str_starts_with($linea, '#'),
    ));
}

it('cuenta una ruta con nombre por su nombre', function () {
    $this->getJson('/estado.json')->assertOk();
    $this->getJson('/estado.json')->assertOk();

    expect(metricasActuales())
        ->toContain('pmbok_http_peticiones_total{ruta="estado.json",metodo="GET",clase="2xx"} 2')
        ->toContain('pmbok_http_duracion_segundos_count{area="estado"} 2');
});

it('cuenta una ruta sin nombre por su patrón, no por la dirección real', function () {
    Route::get('/_prueba/sin-nombre/{id}', fn (string $id) => "ok {$id}");

    $this->get('/_prueba/sin-nombre/1')->assertOk();
    $this->get('/_prueba/sin-nombre/2')->assertOk();

    expect(metricasActuales())
        ->toContain('pmbok_http_peticiones_total{ruta="_prueba/sin-nombre/{id}",metodo="GET",clase="2xx"} 2')
        ->not->toContain('sin-nombre/1');
});

it('agrupa todas las direcciones inexistentes en una única serie sin_ruta', function () {
    foreach (range(1, 100) as $n) {
        $this->get("/no-existe-{$n}")->assertNotFound();
    }

    $texto = metricasActuales();

    expect($texto)->toContain('pmbok_http_peticiones_total{ruta="sin_ruta",metodo="GET",clase="4xx"} 100')
        ->and(substr_count($texto, 'pmbok_http_peticiones_total{ruta="sin_ruta"'))->toBe(1)
        ->and($texto)->not->toContain('no-existe');
});

it('cuenta como 5xx una petición cuyo controlador lanza una excepción', function () {
    Route::get('/_prueba/explota', fn () => throw new RuntimeException('Fallo de prueba'))->name('prueba.explota');

    $this->get('/_prueba/explota')->assertStatus(500);

    expect(metricasActuales())
        ->toContain('pmbok_http_peticiones_total{ruta="prueba.explota",metodo="GET",clase="5xx"} 1');
});

it('no cuenta las lecturas de /metrics ni la salud /up', function () {
    $this->get('/metrics')->assertOk();
    $this->get('/up')->assertOk();

    expect(metricasActuales())
        ->not->toContain('ruta="observabilidad.metricas"')
        ->not->toContain('ruta="up"')
        ->not->toContain('pmbok_http_peticiones_total{');
});

it('atiende la petición igual y deja un aviso en el log si el registro de métricas falla', function () {
    app()->instance(RegistroMetricas::class, new RegistroMetricas(new LectorMemoria, new class implements Adapter
    {
        public function collect(): array
        {
            throw new RuntimeException('Almacén caído');
        }

        public function updateSummary(array $data): void
        {
            throw new RuntimeException('Almacén caído');
        }

        public function updateHistogram(array $data): void
        {
            throw new RuntimeException('Almacén caído');
        }

        public function updateGauge(array $data): void
        {
            throw new RuntimeException('Almacén caído');
        }

        public function updateCounter(array $data): void
        {
            throw new RuntimeException('Almacén caído');
        }

        public function wipeStorage(): void {}
    }));

    Log::spy();

    $this->getJson('/estado.json')
        ->assertOk()
        ->assertJsonPath('estado', 'operativo');

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(fn (string $mensaje, array $contexto) => str_contains($mensaje, 'métricas') && $contexto['error'] === 'Almacén caído');
});

it('atiende la petición igual si no se puede crear el registro de métricas', function () {
    // Por ejemplo, METRICAS_ALMACEN=apcu con APCu desactivado: el fallo llega al resolver el registro.
    app()->bind(RegistroMetricas::class, fn () => throw new RuntimeException('APCu no disponible'));

    Log::spy();

    $this->getJson('/estado.json')
        ->assertOk()
        ->assertJsonPath('estado', 'operativo');

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(fn (string $mensaje, array $contexto) => str_contains($mensaje, 'métricas') && $contexto['error'] === 'APCu no disponible');
});

it('mantiene la cardinalidad por debajo de 2 000 series con todas las rutas registradas', function () {
    $registro = app(RegistroMetricas::class);

    foreach (Route::getRoutes()->getRoutes() as $ruta) {
        foreach ([200, 302, 404, 500] as $estado) {
            $registro->registrarPeticion($ruta->getName() ?? $ruta->uri(), $ruta->methods()[0], $estado, 0.1);
        }
    }

    expect(contarSeries($registro->exponer()))->toBeLessThan(2000);
});

it('se mantiene por debajo de 2 000 series con las rutas reales más un margen de 150 rutas en 10 áreas nuevas', function () {
    // Margen para las pantallas de las specs que faltan (007, 009, 010 y 012): el histograma crece por área, no por ruta
    // (research D-08). Cada ruta registra las cuatro clases de resultado, el peor caso del contador.
    $registro = app(RegistroMetricas::class);
    $nombres = collect(Route::getRoutes()->getRoutes())->map(fn ($ruta) => [$ruta->getName() ?? $ruta->uri(), $ruta->methods()[0]]);
    $reales = $nombres->count();

    for ($i = 0; $i < 150; $i++) {
        $nombres->push(['nueva'.($i % 10).'.pantalla'.$i.'.accion', $i % 2 === 0 ? 'GET' : 'POST']);
    }

    foreach ($nombres as [$ruta, $metodo]) {
        foreach ([200, 302, 404, 500] as $estado) {
            $registro->registrarPeticion($ruta, $metodo, $estado, 0.1);
        }
    }

    $texto = $registro->exponer();
    $areas = $nombres->map(fn (array $ruta) => RegistroMetricas::area($ruta[0]))->unique()->count();

    expect($nombres->count())->toBe($reales + 150)
        ->and(substr_count($texto, 'pmbok_http_peticiones_total{'))->toBe($nombres->count() * 4)
        ->and(substr_count($texto, 'pmbok_http_duracion_segundos_'))->toBe($areas * (count(RegistroMetricas::BUCKETS) + 3))
        ->and(contarSeries($texto))->toBeLessThan(2000);
});
