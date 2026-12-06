<?php

use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historias 2 y 6: el listado del portafolio muestra a cada gerente solo sus proyectos y al
// Superadmin todos (FR-005, FR-008; contracts/rutas-http.md → "Portafolio").

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->usuario = fn (string $correo) => User::query()->where('email', $correo)->firstOrFail();
});

it('muestra al Superadmin todos los proyectos, por nombre', function () {
    $html = $this->actingAs(($this->usuario)('pmo@pmbok.local'))->get('/proyectos')->assertOk()->getContent();

    $nombres = Proyecto::query()->orderBy('nombre')->pluck('nombre')->all();
    $posiciones = array_map(fn (string $nombre) => mb_strpos($html, e($nombre)), $nombres);

    expect($posiciones)->each->not->toBeFalse()
        ->and($posiciones)->toBe(collect($posiciones)->sort()->values()->all())
        ->and($html)->toContain('5 proyectos')
        ->and($html)->toContain(route('proyectos.create'));
});

it('muestra a cada gerente solo sus proyectos, aunque pida los de otro', function (string $correo, array $codigos) {
    $gerente = ($this->usuario)($correo);
    $otro = User::query()->where('email', '!=', $correo)->where('rol', 'administrador')->firstOrFail();

    $html = $this->actingAs($gerente)->get('/proyectos?gerente='.$otro->getKey())->assertOk()->getContent();

    foreach (Proyecto::query()->get() as $proyecto) {
        in_array($proyecto->codigo, $codigos, true)
            ? expect($html)->toContain($proyecto->codigo)
            : expect($html)->not->toContain($proyecto->codigo);
    }
    expect($html)->not->toContain(route('proyectos.create'))
        ->and($html)->toContain('Mis proyectos');
})->with([
    'gerente1' => ['gerente1@pmbok.local', ['PRY-001', 'PRY-004']],
    'gerente2' => ['gerente2@pmbok.local', ['PRY-002', 'PRY-005']],
    'gerente3' => ['gerente3@pmbok.local', ['PRY-003']],
]);

it('muestra el estado vacío a un gerente sin proyectos', function () {
    $this->actingAs(User::factory()->gerente()->create())->get('/proyectos')
        ->assertOk()
        ->assertSeeText('Todavía no tienes proyectos asignados.');
});

it('cierra la sesión de un usuario desactivado', function () {
    $gerente = ($this->usuario)('gerente1@pmbok.local');
    $this->actingAs($gerente);
    $gerente->update(['activo' => false]);

    $this->get('/proyectos')->assertRedirect(route('login'));
    $this->assertGuest();
});
