<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\EstadoDependencia;
use App\Services\Estado\VerificadorBaseDatos;
use Carbon\CarbonImmutable;

function baseDatosSimulada(Disponibilidad $disponibilidad): void
{
    app()->instance(VerificadorBaseDatos::class, new class($disponibilidad) implements VerificadorBaseDatos
    {
        public function __construct(private Disponibilidad $disponibilidad) {}

        public function verificar(): EstadoDependencia
        {
            return new EstadoDependencia(
                'base_datos',
                'Base de datos',
                $this->disponibilidad,
                $this->disponibilidad === Disponibilidad::Operativa ? 2 : null,
            );
        }
    });
}

afterEach(fn () => CarbonImmutable::setTestNow());

it('muestra la página de estado operativa en español', function () {
    baseDatosSimulada(Disponibilidad::Operativa);

    $this->get('/estado')
        ->assertOk()
        ->assertSee('<html lang="es">', false)
        ->assertSee('<title>Estado del sistema · '.e(config('app.name')).'</title>', false)
        ->assertSeeText('Estado del sistema')
        ->assertSeeText(config('app.name'))
        ->assertSeeText(config('app.version'))
        ->assertSeeText(config('app.env'))
        ->assertSeeText('Operativo')
        ->assertSeeText('Base de datos')
        ->assertSeeText('Operativa');
});

it('tiene una estructura accesible: un solo h1, header y main', function () {
    baseDatosSimulada(Disponibilidad::Operativa);

    $html = $this->get('/estado')->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<header')
        ->and($html)->toContain('<main');
});

it('muestra la hora de la comprobación en la zona horaria de visualización', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-05 15:04:05', 'UTC'));
    baseDatosSimulada(Disponibilidad::Operativa);

    // 15:04:05 UTC = 10:04:05 en America/Guayaquil (UTC-5).
    $this->get('/estado')->assertSeeText('05/12/2026 10:04:05');
});

it('muestra el estado degradado con 503 sin exponer detalles internos', function () {
    baseDatosSimulada(Disponibilidad::NoDisponible);

    $this->get('/estado')
        ->assertStatus(503)
        ->assertSeeText('Degradado')
        ->assertSeeText('No disponible')
        ->assertDontSee('mongodb://', false)
        ->assertDontSee('Exception', false)
        ->assertDontSee('Stack trace', false);
});

it('redirige la raíz a la página de estado', function () {
    $this->get('/')->assertRedirect('/estado');
});
