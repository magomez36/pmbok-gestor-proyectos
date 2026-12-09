<?php

use App\Models\EntregableProducto;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudCambio;
use App\Models\User;
use App\Services\Cierre\AceptacionFormal;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 1; FR-002, FR-003, FR-004, FR-005; research D-11.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Gina Torres']);
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto] = Cierre::proyecto($this->gerente);
    $this->servicio = app(AceptacionFormal::class);
});

it('registra la aceptación formal y completa el entregable con su referencia', function () {
    Cierre::entregableAceptado($this->proyecto, 'Portal publicado');
    Cierre::entregableAceptado($this->proyecto, 'Manual de usuario');

    $this->servicio->registrar($this->proyecto, Cierre::aceptacion());

    $registro = Ejecucion::registro('cierre.aceptacion.registrada');
    $entregable = EntregableProyecto::query()->where('clave', Cierre::ACEPTACION)->sole();

    expect($registro->descripcion_accion)->toBe('Aceptación formal de los entregables')
        ->and($registro->proyecto_id)->toBe($this->proyecto->id)
        ->and($registro->datos)->toMatchArray([
            'aceptado_por' => 'Rosa Vega', 'rol' => 'Sponsor', 'fecha' => '2027-03-15',
            'comentario' => 'El cliente acepta formalmente todos los entregables.',
            'entregables' => ['Manual de usuario', 'Portal publicado'],
        ])
        ->and(Ejecucion::cambios($registro))->toBe([
            'aceptado_por' => [null, 'Rosa Vega'], 'rol' => [null, 'Sponsor'], 'fecha' => [null, '2027-03-15'],
            'comentario' => [null, 'El cliente acepta formalmente todos los entregables.'],
            'entregables' => [null, 'Manual de usuario, Portal publicado'],
        ])
        ->and($entregable->completado)->toBeTrue()
        ->and($entregable->comentario)->toBe('El cliente acepta formalmente todos los entregables.')
        ->and($entregable->referencia)->toBe([
            'tipo' => 'Aceptación formal', 'id' => $registro->id,
            'descripcion' => 'Aceptada por Rosa Vega (Sponsor) el 15/03/2027: 2 entregables.',
        ]);
});

it('no la registra si falta algo y explica qué', function (Closure $preparar, string $motivo) {
    $preparar($this->proyecto);

    expect(Ejecucion::errores(fn () => $this->servicio->registrar($this->proyecto, Cierre::aceptacion())))->toBe(['cierre' => [$motivo]])
        ->and(Ejecucion::cuenta('cierre.aceptacion.registrada'))->toBe(0)
        ->and(Ejecucion::entregableCompleto($this->proyecto, Cierre::ACEPTACION))->toBeFalse();
})->with([
    'sin entregables' => [fn () => null, 'Todavía no hay entregables al cliente: hace falta al menos uno aceptado.'],
    'uno presentado' => [function ($proyecto) {
        Cierre::entregableAceptado($proyecto);
        EntregableProducto::factory()->presentado()->create(['proyecto_id' => $proyecto->id, 'nombre' => 'Informe técnico']);
    }, 'Hay 1 entregable sin aceptar: Informe técnico.'],
    'una solicitud en análisis' => [function ($proyecto) {
        Cierre::entregableAceptado($proyecto);
        SolicitudCambio::factory()->enAnalisis()->create(['proyecto_id' => $proyecto->id, 'codigo' => 'SC-03']);
    }, 'Hay 1 solicitud de cambio pendiente: SC-03.'],
]);

it('no la registra fuera de la fase de Cierre', function () {
    ['proyecto' => $proyecto] = Cierre::proyecto($this->gerente, Fase::SeguimientoControl, 'PRY-901');
    Cierre::entregableAceptado($proyecto);

    expect(Ejecucion::errores(fn () => $this->servicio->registrar($proyecto, Cierre::aceptacion())))
        ->toHaveKey('cierre');
});

it('no deja nada si la bitácora no puede escribirse', function () {
    Cierre::entregableAceptado($this->proyecto);
    Ejecucion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->registrar($this->proyecto, Cierre::aceptacion()))->toThrow(RuntimeException::class);

    expect(EntregableProyecto::query()->where('clave', Cierre::ACEPTACION)->exists())->toBeFalse()
        ->and(RegistroAuditoria::query()->count())->toBe(0);
});
