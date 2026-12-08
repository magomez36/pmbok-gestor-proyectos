<?php

use App\Models\Enums\EstadoActa;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inicio\ActaConstitucionService;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 2: validación de la aprobación (FR-005; research D-11; data-model.md →
// ActaConstitucion.aprobacion; contracts/rutas-http.md → "Campos de la aprobación").

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Auth::login($this->gerente);
    $this->acta = app(ActaConstitucionService::class)->crear($this->proyecto, Inicio::datosDeActa());
    $this->actingAs($this->gerente);
});

it('valida la aprobación con mensajes en español', function (array $datos, string $campo, string $mensaje) {
    $this->post(route('inicio.acta.aprobacion.store', $this->proyecto), [
        'fecha_aprobacion' => '2026-12-01',
        'comentario' => 'Aprobada en el comité.',
        ...$datos,
    ])->assertSessionHasErrors([$campo => $mensaje]);

    expect($this->acta->fresh()->estado)->toBe(EstadoActa::Borrador);
})->with([
    'sin fecha' => [['fecha_aprobacion' => ''], 'fecha_aprobacion', 'El campo fecha de la aprobación es obligatorio.'],
    'fecha sin formato' => [['fecha_aprobacion' => '01/12/2026'], 'fecha_aprobacion', 'La fecha de la aprobación debe tener el formato AAAA-MM-DD.'],
    'fecha imposible' => [['fecha_aprobacion' => '2026-02-30'], 'fecha_aprobacion', 'La fecha de la aprobación debe tener el formato AAAA-MM-DD.'],
    'fecha futura' => [['fecha_aprobacion' => '2099-01-01'], 'fecha_aprobacion', 'La fecha de la aprobación no puede ser posterior a hoy.'],
    'sin comentario' => [['comentario' => ' '], 'comentario', 'El campo comentario es obligatorio.'],
    'comentario largo' => [['comentario' => str_repeat('a', 1001)], 'comentario', 'El campo comentario no debe tener más de 1000 caracteres.'],
]);

it('acepta como hoy el día de la zona de presentación, aunque en UTC ya sea mañana', function () {
    // 21:30 del 5 de diciembre en Guayaquil = 02:30 del 6 de diciembre en UTC.
    $this->travelTo(CarbonImmutable::parse('2026-12-06 02:30:00', 'UTC'));

    $this->post(route('inicio.acta.aprobacion.store', $this->proyecto), ['fecha_aprobacion' => '2026-12-06', 'comentario' => 'Mañana.'])
        ->assertSessionHasErrors(['fecha_aprobacion' => 'La fecha de la aprobación no puede ser posterior a hoy.']);

    $this->post(route('inicio.acta.aprobacion.store', $this->proyecto), ['fecha_aprobacion' => '2026-12-05', 'comentario' => 'Hoy.'])
        ->assertSessionHasNoErrors();

    expect($this->acta->fresh()->aprobacion['aprobada_en'])->toBe('2026-12-05T12:00:00Z');
});
