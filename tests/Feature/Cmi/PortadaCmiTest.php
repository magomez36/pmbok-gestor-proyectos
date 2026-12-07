<?php

use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 005, historia 4: la portada lleva al cuadro de mando y resume la salud (FR-016, SC-004; research D-11).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
    $this->portada = fn (string $correo) => $this->actingAs(User::query()->where('email', $correo)->firstOrFail())->get('/')->assertOk()->getContent();
});

it('convierte la tarjeta en un enlace y resume la salud de los proyectos visibles', function (string $correo, array $cifras) {
    $html = ($this->portada)($correo);
    $seccion = (string) str(html_entity_decode(strip_tags(str($html)->after('id="titulo-cuadro"')->before('</section>')->value())))->squish();

    expect($html)->not->toContain('Próximamente')
        ->and($html)->toMatch('/<a href="'.preg_quote(route('cmi.index'), '/').'"[^>]*>Cuadro de mando<\/a>/')
        ->and($seccion)->toContain("En verde {$cifras[0]}")->toContain("En amarillo {$cifras[1]}")->toContain("En rojo {$cifras[2]}");
})->with([
    'Superadmin' => ['pmo@pmbok.local', [2, 1, 1]],
    'gerente' => ['gerente1@pmbok.local', [1, 1, 0]],
]);

it('mantiene el estado vacío sin proyectos visibles', function (string $correo, string $titulo) {
    Proyecto::query()->delete();

    expect(($this->portada)($correo))->toContain($titulo)->not->toContain('En verde');
})->with([
    'Superadmin' => ['pmo@pmbok.local', 'El cuadro de mando aún no tiene datos.'],
    'gerente' => ['gerente1@pmbok.local', 'Tu cuadro de mando aparecerá con tu primer proyecto.'],
]);
