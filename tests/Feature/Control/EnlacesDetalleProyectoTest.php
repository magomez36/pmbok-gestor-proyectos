<?php

use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008, research D-14: desde el detalle del proyecto se llega a las pantallas de Seguimiento y control (docs/contratos.md §8).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
});

it('enlaza con las cinco pantallas para el gerente y para el Superadmin', function (string $ruta) {
    foreach ([$this->gerente, User::factory()->superadmin()->create()] as $usuario) {
        $this->actingAs($usuario)->get(route('proyectos.show', $this->proyecto))->assertOk()->assertSee('href="'.route($ruta, $this->proyecto).'"', false);
        $this->get(route($ruta, $this->proyecto))->assertOk();
    }
})->with(['control.valor-ganado.show', 'control.cambios.index', 'control.lineas-base.index', 'control.riesgos.index', 'control.lecciones.index']);

it('no pinta nada para un gerente que no tiene el proyecto', function () {
    $this->actingAs(User::factory()->gerente()->create());

    expect(trim(view('control.partes.enlaces-proyecto', ['proyecto' => $this->proyecto])->render()))->toBe('');
});
