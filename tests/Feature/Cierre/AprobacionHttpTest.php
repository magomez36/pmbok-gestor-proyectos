<?php

use App\Models\Enums\Fase;
use App\Models\User;
use App\Services\Cierre\AceptacionFormal;
use App\Services\Cierre\InformeService;
use App\Services\Cierre\LeccionesCierre;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 4; FR-011, FR-012; contracts/rutas-http.md → aprobación.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Cierre::proyecto($this->gerente);
});

function completarCierre($proyecto, $partes, $gerente): void
{
    Auth::login($gerente);
    Cierre::terminarTrabajo($partes);
    Cierre::entregableAceptado($proyecto);
    Cierre::leccion($proyecto);
    app(AceptacionFormal::class)->registrar($proyecto, Cierre::aceptacion());
    app(InformeService::class)->guardar($proyecto, ['resumen' => 'Resumen.', 'conclusiones' => 'Conclusiones.', 'comentarios' => [], 'cumplidos' => []]);
    app(InformeService::class)->aprobar($proyecto);
    app(LeccionesCierre::class)->consolidar($proyecto);
    Auth::logout();
}

it('explica qué falta y no ofrece el formulario', function () {
    $this->actingAs($this->gerente)->get(route('cierre.aprobacion.show', $this->proyecto))
        ->assertOk()
        ->assertSee('Todavía no se puede cerrar')
        ->assertSee('Todavía no hay informe final.')
        ->assertDontSee('name="aprobado_por"', false);
});

it('revisa los datos, pide la confirmación y cierra el proyecto', function () {
    completarCierre($this->proyecto, $this->partes, $this->gerente);

    $this->actingAs($this->gerente)->get(route('cierre.aprobacion.show', $this->proyecto))
        ->assertOk()->assertSee('name="aprobado_por"', false)->assertSee('Revisar el cierre');

    $this->get(route('cierre.aprobacion.show', [$this->proyecto, 'revisar' => 1, ...Cierre::aprobacion()]))
        ->assertOk()
        ->assertSee('¿Cerrar el proyecto')
        ->assertSee('Rosa Vega (Sponsor)')
        ->assertSee('Sí, cerrar el proyecto');

    $this->post(route('cierre.aprobacion.store', $this->proyecto), Cierre::aprobacion())
        ->assertRedirect(route('cierre.resumen', $this->proyecto))
        ->assertSessionHas('status', 'Proyecto cerrado.');

    expect($this->proyecto->refresh()->estaCerrado())->toBeTrue();

    $this->get(route('cierre.aprobacion.show', $this->proyecto))
        ->assertOk()->assertSee('Proyecto cerrado')->assertSee('Rosa Vega')->assertDontSee('name="aprobado_por"', false);
});

it('vuelve al formulario con los errores si los datos no son válidos', function () {
    completarCierre($this->proyecto, $this->partes, $this->gerente);

    $this->actingAs($this->gerente)->get(route('cierre.aprobacion.show', [$this->proyecto, 'revisar' => 1, ...Cierre::aprobacion(['aprobado_por' => '', 'fecha_aprobacion' => '2027-03-16'])]))
        ->assertRedirect(route('cierre.aprobacion.show', $this->proyecto))
        ->assertSessionHasErrors(['aprobado_por', 'fecha_aprobacion'])
        ->assertSessionHasInput('rol_aprobador', 'Sponsor');

    $this->post(route('cierre.aprobacion.store', $this->proyecto), Cierre::aprobacion(['comentario' => '']))
        ->assertSessionHasErrors('comentario');
});

it('no cierra si algo dejó de cumplirse entre la revisión y la confirmación', function () {
    completarCierre($this->proyecto, $this->partes, $this->gerente);
    Cierre::leccion($this->proyecto, ['fase' => Fase::Cierre]);

    $this->actingAs($this->gerente)->post(route('cierre.aprobacion.store', $this->proyecto), Cierre::aprobacion())
        ->assertRedirect(route('cierre.aprobacion.show', $this->proyecto))
        ->assertSessionHasErrors('cierre');

    expect($this->proyecto->refresh()->estaCerrado())->toBeFalse();
});

it('la confirmación tiene un solo título principal', function () {
    completarCierre($this->proyecto, $this->partes, $this->gerente);

    $html = $this->actingAs($this->gerente)->get(route('cierre.aprobacion.show', [$this->proyecto, 'revisar' => 1, ...Cierre::aprobacion()]))->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
});
