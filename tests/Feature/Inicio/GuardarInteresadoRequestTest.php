<?php

use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 3: validación del interesado con mensajes en español (FR-008; data-model.md →
// interesados; contracts/rutas-http.md → "Campos del formulario del interesado").

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    $this->actingAs($this->gerente);
});

it('valida el interesado con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('inicio.interesados.create', $this->proyecto))
        ->post(route('inicio.interesados.store', $this->proyecto), Inicio::formularioDeInteresado($datos))
        ->assertRedirect(route('inicio.interesados.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(Interesado::query()->count())->toBe(0);
})->with([
    'sin nombre' => [['nombre' => ' '], 'nombre', 'El campo nombre es obligatorio.'],
    'nombre largo' => [['nombre' => str_repeat('a', 151)], 'nombre', 'El campo nombre no debe tener más de 150 caracteres.'],
    'sin cargo' => [['cargo' => ''], 'cargo', 'El campo rol o cargo es obligatorio.'],
    'cargo largo' => [['cargo' => str_repeat('a', 151)], 'cargo', 'El campo rol o cargo no debe tener más de 150 caracteres.'],
    'sin organización' => [['organizacion' => ''], 'organizacion', 'El campo organización es obligatorio.'],
    'correo no válido' => [['correo' => 'marta@'], 'correo', 'El campo correo debe ser una dirección de correo válida.'],
    'sin interno o externo' => [['es_interno' => ''], 'es_interno', 'El campo interno o externo es obligatorio.'],
    'interno con valor raro' => [['es_interno' => 'quizá'], 'es_interno', 'El valor elegido en interno o externo no es válido.'],
    'sin poder' => [['poder' => ''], 'poder', 'El campo poder es obligatorio.'],
    'poder cero' => [['poder' => '0'], 'poder', 'El valor elegido en poder no es válido.'],
    'poder seis' => [['poder' => '6'], 'poder', 'El valor elegido en poder no es válido.'],
    'poder decimal' => [['poder' => '2.5'], 'poder', 'El valor elegido en poder no es válido.'],
    'sin interés' => [['interes' => ''], 'interes', 'El campo interés es obligatorio.'],
    'interés seis' => [['interes' => '6'], 'interes', 'El valor elegido en interés no es válido.'],
    'sin estrategia' => [['estrategia' => ''], 'estrategia', 'El campo estrategia de involucramiento es obligatorio.'],
    'estrategia larga' => [['estrategia' => str_repeat('a', 1001)], 'estrategia', 'El campo estrategia de involucramiento no debe tener más de 1000 caracteres.'],
    'sin sponsor sí o no' => [['es_patrocinador' => ''], 'es_patrocinador', 'El campo es el sponsor es obligatorio.'],
]);

it('guarda los tipos correctos: enteros para poder e interés, booleanos y correo vacío como null', function () {
    $this->post(route('inicio.interesados.store', $this->proyecto), Inicio::formularioDeInteresado([
        'correo' => '', 'es_interno' => '0', 'es_patrocinador' => '1', 'poder' => '3', 'interes' => '2',
    ]))->assertSessionHasNoErrors();

    $interesado = Interesado::query()->sole();

    expect($interesado->correo)->toBeNull()
        ->and($interesado->es_interno)->toBeFalse()
        ->and($interesado->es_patrocinador)->toBeTrue()
        ->and($interesado->poder)->toBe(3)
        ->and($interesado->interes)->toBe(2);
});
