<?php

use App\Models\Enums\EstadoSolicitudCambio as Estado;
use App\Models\Enums\TipoLineaBase as Linea;
use App\Models\SolicitudCambio;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Control\Soporte\Escenario;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008, historia 2: pantallas de las solicitudes de cambio (FR-006 a FR-009; contracts/rutas-http.md).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->e = new Escenario;
    $this->actingAs($this->e->gerente);
    $this->ruta = fn (string $nombre, ?SolicitudCambio $s = null) => route("control.cambios.{$nombre}", array_filter([$this->e->proyecto, $s?->id]));
    $this->analisis = ['lineas' => ['cronograma', 'costo'], 'alcance' => '', 'cronograma_dias' => '10', 'costo' => '1.500,00', 'riesgos' => 'Más carga.', 'calidad' => 'Ninguno.'];
});

it('recorre el trámite completo hasta la aprobación', function () {
    $this->get(($this->ruta)('index'))->assertOk()->assertSee('Todavía no hay solicitudes de cambio.');
    $this->get(($this->ruta)('create'))->assertOk();
    $this->post(($this->ruta)('store'), ['titulo' => 'Pago con tarjeta', 'descripcion' => 'Lo pide finanzas.', 'justificacion' => 'Norma.'])->assertSessionHasNoErrors();
    $s = SolicitudCambio::query()->sole();

    $this->get(($this->ruta)('show', $s))->assertOk()->assertSee('SC-01')->assertSee('Registrada')->assertSee('Analizar el impacto')->assertDontSee('Aprobar');
    $this->get(($this->ruta)('edit', $s))->assertOk()->assertSee('Pago con tarjeta');
    $this->put(($this->ruta)('update', $s), ['titulo' => 'Pago con tarjetas', 'descripcion' => 'Lo pide finanzas.', 'justificacion' => 'Norma.'])->assertRedirect(($this->ruta)('show', $s));
    $this->get(($this->ruta)('analisis.edit', $s))->assertOk();
    $this->put(($this->ruta)('analisis.update', $s), $this->analisis)->assertRedirect(($this->ruta)('show', $s));
    $this->get(($this->ruta)('show', $s))->assertSee('En análisis')->assertSee('$ 1.500,00')->assertSee('10 días');

    $this->get(($this->ruta)('aprobar.create', $s))->assertOk()->assertSee('Desarrollo')->assertSee('Pruebas')->assertDontSee('value="'.$this->e->terminada->id.'"', false)->assertDontSee('Elemento del alcance');
    $this->post(($this->ruta)('aprobar.store', $s), [
        'comentario' => 'Aprobada por el comité.', 'actividades' => [$this->e->futura->id], 'actividad_costo_id' => $this->e->futura->id, 'categoria' => 'software',
    ])->assertRedirect(($this->ruta)('show', $s))->assertSessionHas('status');

    expect($s->fresh()->titulo)->toBe('Pago con tarjetas')
        ->and($s->fresh()->estado)->toBe(Estado::Aprobada)
        ->and($this->e->vigente(Linea::Costo)->contenido['total_centavos'])->toBe(1_150_000);
    $this->get(($this->ruta)('show', $s))->assertSee('Aprobada por el comité.')->assertSee('Cronograma, versión 2')->assertSee('Costo, versión 2')->assertDontSee('Analizar el impacto');
    $this->get(($this->ruta)('index'))->assertSee('SC-01')->assertSee('Aprobada');
});

it('registra el rechazo', function () {
    $s = $this->e->solicitud(dias: 5);

    $this->get(($this->ruta)('rechazar.create', $s))->assertOk();
    $this->post(($this->ruta)('rechazar.store', $s), ['comentario' => ''])->assertSessionHasErrors('comentario');
    $this->post(($this->ruta)('rechazar.store', $s), ['comentario' => 'No cabe en el plazo.'])->assertRedirect(($this->ruta)('show', $s));
    $this->get(($this->ruta)('show', $s))->assertSee('Rechazada')->assertSee('No cabe en el plazo.');
});

it('valida la solicitud', function () {
    $this->post(($this->ruta)('store'), ['titulo' => ' ', 'descripcion' => '', 'justificacion' => ''])->assertSessionHasErrors(['titulo', 'descripcion', 'justificacion']);
});

it('exige que el impacto corresponda a las líneas base afectadas', function (array $cambios, string $campo) {
    $s = $this->e->solicitud(dias: 5);

    $this->put(($this->ruta)('analisis.update', $s), [...$this->analisis, ...$cambios])->assertSessionHasErrors($campo);
    expect($s->fresh()->impacto['cronograma_dias'])->toBe(5);
})->with([
    'sin líneas' => [['lineas' => []], 'lineas'],
    'línea desconocida' => [['lineas' => ['calidad']], 'lineas.0'],
    'cronograma sin días' => [['cronograma_dias' => '0'], 'cronograma_dias'],
    'días sin cronograma' => [['lineas' => ['costo']], 'cronograma_dias'],
    'costo en cero' => [['costo' => '0'], 'costo'],
    'costo mal escrito' => [['costo' => 'mucho'], 'costo'],
    'costo sin la línea' => [['lineas' => ['cronograma']], 'costo'],
    'alcance sin describir' => [['lineas' => ['alcance', 'cronograma', 'costo']], 'alcance'],
]);

it('vuelve a la ficha con el motivo si el paso no corresponde', function () {
    $registrada = SolicitudCambio::factory()->create(['proyecto_id' => $this->e->proyecto->id, 'codigo' => 'SC-07']);
    $decidida = SolicitudCambio::factory()->rechazada()->create(['proyecto_id' => $this->e->proyecto->id, 'codigo' => 'SC-08']);

    $this->get(($this->ruta)('aprobar.create', $registrada))->assertRedirect(($this->ruta)('show', $registrada))->assertSessionHasErrors('cambio');
    foreach (['edit', 'analisis.edit', 'aprobar.create', 'rechazar.create'] as $paso) {
        $this->get(($this->ruta)($paso, $decidida))->assertRedirect(($this->ruta)('show', $decidida))->assertSessionHasErrors('cambio');
    }
});

it('conserva lo escrito y señala el campo si la aprobación no se puede aplicar', function () {
    $s = $this->e->solicitud(dias: 5);

    $this->from(($this->ruta)('aprobar.create', $s))->post(($this->ruta)('aprobar.store', $s), ['comentario' => 'Sí.', 'actividades' => []])
        ->assertRedirect(($this->ruta)('aprobar.create', $s))->assertSessionHasErrors('actividades')->assertSessionHasInput('comentario', 'Sí.');
});
