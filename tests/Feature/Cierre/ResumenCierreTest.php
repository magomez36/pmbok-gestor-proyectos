<?php

use App\Models\EntregableProducto;
use App\Models\Enums\EstadoProyecto;
use App\Models\User;
use App\Services\Cierre\AceptacionFormal;
use App\Services\Cierre\ResumenCierre;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 6; FR-019, FR-020; research D-04 y D-14.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Cierre::proyecto($this->gerente);
});

it('lista los entregables del Cierre con lo que falta', function () {
    $resumen = app(ResumenCierre::class)->entregables($this->proyecto);

    expect($resumen['completos'])->toBe(0)->and($resumen['total'])->toBe(3)
        ->and(collect($resumen['entregables'])->pluck('clave')->all())->toBe([Cierre::ACEPTACION, Cierre::INFORME, Cierre::LECCIONES])
        ->and($resumen['entregables'][1]['motivo'])->toBe('Todavía no hay informe final.');
});

it('pide registrar el acto aunque la condición ya se cumpla', function () {
    Cierre::entregableAceptado($this->proyecto);

    $resumen = app(ResumenCierre::class)->entregables($this->proyecto);

    expect($resumen['entregables'][0]['motivo'])->toBe(ResumenCierre::SIN_REGISTRAR);
});

it('avisa de que un entregable completo ya no se cumple', function () {
    Auth::login($this->gerente);
    Cierre::entregableAceptado($this->proyecto);
    app(AceptacionFormal::class)->registrar($this->proyecto, Cierre::aceptacion());
    EntregableProducto::factory()->presentado()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Anexo']);

    $primero = app(ResumenCierre::class)->entregables($this->proyecto)['entregables'][0];

    expect($primero['completo'])->toBeTrue()
        ->and($primero['aviso'])->toBe('Ya no se cumple: Hay 1 entregable sin aceptar: Anexo. Se reabrirá en la próxima acción del cierre.');
});

it('muestra el resumen y los accesos en el detalle del proyecto', function () {
    $this->actingAs($this->gerente)->get(route('cierre.resumen', $this->proyecto))
        ->assertOk()
        ->assertSeeText('0 de 3 entregables del Cierre completos.')
        ->assertSee('Informe final frente a las líneas base')
        ->assertSee('Ir a la aprobación del cierre')
        ->assertSee('aria-label="Ciclo de vida de', false);

    $this->get(route('proyectos.show', $this->proyecto))->assertOk()
        ->assertSee(route('cierre.resumen', $this->proyecto))
        ->assertSee(route('cierre.biblioteca'))
        ->assertSeeText('Aceptación formal, informe final, lecciones aprendidas y aprobación del cierre.');
});

it('muestra el proyecto cerrado sin acciones', function () {
    $this->proyecto->forceFill(['estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()])->save();

    $this->actingAs($this->gerente)->get(route('cierre.resumen', $this->proyecto))
        ->assertOk()->assertSee('Proyecto cerrado')->assertDontSee('Ir a la aprobación del cierre');
    $this->get(route('proyectos.show', $this->proyecto))->assertSeeText('Proyecto cerrado y archivado en solo lectura.');
});

it('muestra los accesos al Superadmin y no a un gerente ajeno', function () {
    $this->actingAs(User::factory()->superadmin()->create())->get(route('proyectos.show', $this->proyecto))
        ->assertOk()->assertSee(route('cierre.resumen', $this->proyecto));
    $this->actingAs(User::factory()->gerente()->create())->get(route('proyectos.show', $this->proyecto))->assertNotFound();
});
