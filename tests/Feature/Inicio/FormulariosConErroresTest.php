<?php

use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004 (T047; FR-021): con errores, el formulario vuelve con el resumen, el mensaje junto a cada campo y lo
// que se había escrito.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    $this->actingAs($this->gerente);
});

it('el formulario del acta vuelve con los errores en línea y los valores escritos', function () {
    $this->from(route('inicio.acta.create', $this->proyecto))
        ->followingRedirects()
        ->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa(['objetivo' => '', 'presupuesto' => '12,345', 'patrocinador_nombre' => 'Rosa Vega Ortiz']))
        ->assertOk()
        ->assertSee('Revisa los siguientes campos')
        ->assertSee('href="#campo-objetivo"', false)
        ->assertSee('id="campo-objetivo-error"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('El campo objetivo es obligatorio.')
        ->assertSee('value="12,345"', false)
        ->assertSee('value="Rosa Vega Ortiz"', false)
        ->assertSee('El equipo de TI dedica dos personas.');
});

it('el formulario del interesado vuelve con los errores en línea y las opciones elegidas', function () {
    $respuesta = $this->from(route('inicio.interesados.create', $this->proyecto))
        ->followingRedirects()
        ->post(route('inicio.interesados.store', $this->proyecto), Inicio::formularioDeInteresado(['nombre' => '', 'poder' => '2', 'organizacion' => 'Ministerio']))
        ->assertOk()
        ->assertSee('Revisa los siguientes campos')
        ->assertSee('id="campo-nombre-error"', false)
        ->assertSee('El campo nombre es obligatorio.')
        ->assertSee('value="Ministerio"', false)
        ->assertSee('id="campo-poder-2"', false);

    expect($respuesta->getContent())->toMatch('/id="campo-poder-2"[^>]*checked/')
        ->not->toMatch('/id="campo-poder-5"[^>]*checked/');

    $html = $this->get(route('inicio.interesados.create', $this->proyecto))->getContent();
    expect($html)->not->toContain('Revisa los siguientes campos');
});
