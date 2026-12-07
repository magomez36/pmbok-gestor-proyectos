<?php

use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, historia 3: cada persona ve solo lo que le corresponde (FR-014, FR-015, SC-003; research D-10).

beforeEach(function () {
    $this->gerente = User::factory()->gerente()->create();
    $this->propio = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->ajeno = Proyecto::factory()->create(['codigo' => 'PRY-200', 'nombre' => 'Proyecto de otra persona']);
});

it('responde 404 al gerente con un proyecto ajeno y lo registra', function () {
    $this->actingAs($this->gerente)->get(route('cmi.proyecto', $this->ajeno))->assertNotFound()->assertDontSee('Proyecto de otra persona');

    expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->count())->toBe(1);
});

it('responde 404 con un proyecto que no existe', function () {
    $this->actingAs($this->gerente)->get('/proyectos/0123456789abcdef01234567/cuadro-de-mando')->assertNotFound();
});

it('abre al gerente su proyecto y deja de hacerlo si se lo reasignan', function () {
    $this->actingAs($this->gerente)->get(route('cmi.proyecto', $this->propio))->assertOk();

    $this->propio->update(['gerente_id' => (string) User::factory()->gerente()->create()->getKey()]);

    $this->actingAs($this->gerente)->get(route('cmi.proyecto', $this->propio))->assertNotFound();
    $this->actingAs($this->gerente)->get(route('cmi.index'))->assertOk()->assertDontSee('PRY-100');
});

it('abre al Superadmin el cuadro de cualquier proyecto', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->get(route('cmi.proyecto', $this->propio))->assertOk();
    $this->actingAs($superadmin)->get(route('cmi.proyecto', $this->ajeno))->assertOk();
});

it('pide iniciar sesión', function () {
    $this->get(route('cmi.index'))->assertRedirect(route('login'));
    $this->get(route('cmi.proyecto', $this->propio))->assertRedirect(route('login'));
});
