<?php

use App\Models\User;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 012 (auditoría, H4, H6 y H10): el menú principal ofrece siempre el cuadro de mando, la biblioteca de
// lecciones aprendidas y la guía de uso, y marca la sección en la que se está (FR-005, FR-006).

it('ofrece los mismos enlaces fijos en cualquier pantalla, a los dos roles', function (string $rol) {
    $usuario = User::factory()->{$rol}()->create();

    foreach (['inicio', 'proyectos.index', 'demo.guia', 'cierre.biblioteca'] as $pantalla) {
        $this->actingAs($usuario)->get(route($pantalla))->assertOk()
            ->assertSeeInOrder(['aria-label="Principal"', 'Cuadro de mando', 'Lecciones aprendidas', 'Guía de uso'], false);
    }
})->with(['superadmin', 'gerente']);

it('marca como actual la sección en la que se está', function (string $pantalla) {
    $html = $this->actingAs(User::factory()->gerente()->create())->get(route($pantalla))->assertOk()->getContent();

    expect($html)->toMatch('#<nav aria-label="Principal".*href="'.preg_quote(route($pantalla), '#').'"\s+aria-current="page"#s');
})->with(['demo.guia', 'cmi.index', 'cierre.biblioteca']);
