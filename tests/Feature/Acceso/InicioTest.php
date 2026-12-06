<?php

use App\Models\User;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

it('lleva al visitante al inicio de sesión y vuelve a la pantalla de inicio al entrar', function () {
    $this->get('/')->assertRedirect(route('login'));

    User::factory()->create(['email' => 'ana@pmbok.local', 'password' => 'Secreta-123']);
    $this->post('/iniciar-sesion', ['email' => 'ana@pmbok.local', 'password' => 'Secreta-123'])->assertRedirect(url('/'));
});

it('muestra al Superadmin el panel de la PMO con accesos y usuarios activos por rol', function () {
    $superadmin = User::factory()->superadmin()->create(['name' => 'Laura Méndez']);
    User::factory()->gerente()->count(3)->create();
    User::factory()->gerente()->desactivado()->create();

    $html = $this->actingAs($superadmin)->get('/')->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Panel de la PMO')
        ->and($html)->toContain(route('usuarios.index'))
        ->and($html)->toContain(route('auditoria.index'))
        ->and($html)->toContain(route('estado'))
        ->and($html)->toMatch('/Superadmin.*?<dd[^>]*>\s*1\s*<\/dd>/s')
        ->and($html)->toMatch('/Gerente de proyecto.*?<dd[^>]*>\s*3\s*<\/dd>/s')
        ->and($html)->toContain('aria-current="page"');
});

it('muestra al gerente "Mis proyectos" con un estado vacío y sin opciones de Superadmin', function () {
    $html = $this->actingAs(User::factory()->gerente()->create(['name' => 'Carlos Ruiz']))->get('/')->assertOk()->getContent();

    expect($html)->toContain('Mis proyectos')
        ->and($html)->toContain('Todavía no tienes proyectos asignados.')
        ->and($html)->toContain('Carlos Ruiz')
        ->and($html)->toContain('Gerente de proyecto')
        ->and($html)->toContain('Cerrar sesión')
        ->and($html)->not->toContain(route('usuarios.index'))
        ->and($html)->not->toContain(route('auditoria.index'));
});
