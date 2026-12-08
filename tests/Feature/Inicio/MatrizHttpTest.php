<?php

use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 4: matriz de poder e interés accesible (FR-012 a FR-014; research D-13; WCAG 2.2 AA:
// estructura con títulos y listas, orden del DOM igual al visual y nada que dependa solo del color).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    $this->actingAs($this->gerente);
    $crear = fn (string $nombre, int $poder, int $interes, bool $sponsor = false) => Interesado::factory()->create([
        'proyecto_id' => $this->proyecto->id, 'nombre' => $nombre, 'cargo' => "Cargo de {$nombre}", 'poder' => $poder, 'interes' => $interes, 'es_patrocinador' => $sponsor,
    ]);
    $this->rosa = $crear('Rosa Vega', 5, 5);
    $crear('Beto Paz', 4, 2);
    $crear('Carla Gil', 1, 5);
});

it('pinta la matriz como una sección con título, descripción de los ejes y cuatro cuadrantes en el orden clásico', function () {
    $html = $this->get(route('inicio.interesados.index', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('<section aria-labelledby="titulo-matriz"')
        ->and($html)->toContain('<h2 id="titulo-matriz"')
        ->and($html)->toContain('Arriba, los interesados con poder alto; abajo, con poder bajo.')
        ->and(substr_count($html, '<h3 id="cuadrante-'))->toBe(4);

    $this->get(route('inicio.interesados.index', $this->proyecto))->assertSeeInOrder([
        'Mantener satisfecho (1)', 'Poder alto · Interés bajo', 'Beto Paz',
        'Gestionar de cerca (1)', 'Poder alto · Interés alto', 'Rosa Vega',
        'Monitorear (0)', 'Poder bajo · Interés bajo', 'Ningún interesado en este cuadrante.',
        'Mantener informado (1)', 'Poder bajo · Interés alto', 'Carla Gil',
        'Registro de interesados',
    ]);
});

it('cada interesado de la matriz enlaza con su ficha y dice su cargo, poder e interés en texto', function () {
    $this->get(route('inicio.interesados.index', $this->proyecto))
        ->assertSee('href="'.route('inicio.interesados.show', [$this->proyecto, $this->rosa->id]).'"', false)
        ->assertSee('Cargo de Rosa Vega. Poder 5 e interés 5.');
});

it('avisa si ningún interesado es el sponsor y deja de avisar cuando lo hay', function () {
    $this->get(route('inicio.interesados.index', $this->proyecto))->assertSee('Falta el sponsor en el registro');

    $this->rosa->forceFill(['es_patrocinador' => true])->save();

    $this->get(route('inicio.interesados.index', $this->proyecto))->assertDontSee('Falta el sponsor en el registro')->assertSee('Sponsor');
});

it('las vistas de la 004 no escriben colores ni estilos propios', function () {
    $vistas = collect(File::allFiles(resource_path('views/inicio')))->map(fn ($archivo) => $archivo->getContents())->implode("\n");

    expect($vistas)->not->toMatch('/#[0-9a-fA-F]{3,8}\b|rgba?\(|hsla?\(|style="|<style|dark:/');
});
