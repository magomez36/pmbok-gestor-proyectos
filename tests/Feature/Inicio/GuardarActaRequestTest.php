<?php

use App\Models\ActaConstitucion;
use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 1: validación del acta con mensajes en español (FR-001; research D-10, D-12;
// data-model.md → actas_constitucion; contracts/rutas-http.md → "Campos del formulario del acta").

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    $this->actingAs($this->gerente);
});

it('valida el acta con mensajes en español junto a cada campo', function (array $datos, string $campo, string $mensaje) {
    $this->from(route('inicio.acta.create', $this->proyecto))
        ->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa($datos))
        ->assertRedirect(route('inicio.acta.create', $this->proyecto))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(ActaConstitucion::query()->count())->toBe(0);
})->with([
    'objetivo vacío' => [['objetivo' => '  '], 'objetivo', 'El campo objetivo es obligatorio.'],
    'objetivo largo' => [['objetivo' => str_repeat('a', 2001)], 'objetivo', 'El campo objetivo no debe tener más de 2000 caracteres.'],
    'justificación vacía' => [['justificacion' => ''], 'justificacion', 'El campo justificación de negocio es obligatorio.'],
    'justificación larga' => [['justificacion' => str_repeat('a', 2001)], 'justificacion', 'El campo justificación de negocio no debe tener más de 2000 caracteres.'],
    'alcance vacío' => [['alcance_alto_nivel' => ''], 'alcance_alto_nivel', 'El campo alcance de alto nivel es obligatorio.'],
    'alcance largo' => [['alcance_alto_nivel' => str_repeat('a', 4001)], 'alcance_alto_nivel', 'El campo alcance de alto nivel no debe tener más de 4000 caracteres.'],
    'presupuesto vacío' => [['presupuesto' => ''], 'presupuesto', 'El campo presupuesto preliminar es obligatorio.'],
    'presupuesto cero' => [['presupuesto' => '0'], 'presupuesto', 'Escribe un importe mayor que cero y de hasta 1.000.000.000,00, con coma para los decimales: 45000,50.'],
    'presupuesto con punto decimal' => [['presupuesto' => '45000.50'], 'presupuesto', 'Escribe un importe mayor que cero y de hasta 1.000.000.000,00, con coma para los decimales: 45000,50.'],
    'presupuesto negativo' => [['presupuesto' => '-5'], 'presupuesto', 'Escribe un importe mayor que cero y de hasta 1.000.000.000,00, con coma para los decimales: 45000,50.'],
    'inicio vacío' => [['fecha_inicio_preliminar' => ''], 'fecha_inicio_preliminar', 'El campo fecha preliminar de inicio es obligatorio.'],
    'inicio sin formato' => [['fecha_inicio_preliminar' => '15/03/2027'], 'fecha_inicio_preliminar', 'La fecha preliminar de inicio debe tener el formato AAAA-MM-DD.'],
    'fin vacía' => [['fecha_fin_preliminar' => ''], 'fecha_fin_preliminar', 'El campo fecha preliminar de fin es obligatorio.'],
    'fin anterior al inicio' => [['fecha_fin_preliminar' => '2027-03-14'], 'fecha_fin_preliminar', 'La fecha preliminar de fin debe ser posterior a la de inicio.'],
    'fin igual al inicio' => [['fecha_fin_preliminar' => '2027-03-15'], 'fecha_fin_preliminar', 'La fecha preliminar de fin debe ser posterior a la de inicio.'],
    'sponsor sin nombre' => [['patrocinador_nombre' => ''], 'patrocinador_nombre', 'El campo nombre del sponsor es obligatorio.'],
    'sponsor con nombre largo' => [['patrocinador_nombre' => str_repeat('a', 151)], 'patrocinador_nombre', 'El campo nombre del sponsor no debe tener más de 150 caracteres.'],
    'sponsor sin cargo' => [['patrocinador_cargo' => ''], 'patrocinador_cargo', 'El campo cargo del sponsor es obligatorio.'],
    'correo no válido' => [['patrocinador_correo' => 'rosa@'], 'patrocinador_correo', 'El campo correo del sponsor debe ser una dirección de correo válida.'],
    'sin supuestos' => [['supuestos' => "  \n "], 'supuestos', 'El campo supuestos es obligatorio.'],
    'demasiados supuestos' => [['supuestos' => implode("\n", array_fill(0, 21, 'Supuesto.'))], 'supuestos', 'Escribe entre 1 y 20 supuestos, uno por línea.'],
    'supuesto largo' => [['supuestos' => str_repeat('a', 501)], 'supuestos', 'Cada supuesto puede tener como máximo 500 caracteres (línea 1).'],
    'sin restricciones' => [['restricciones' => ''], 'restricciones', 'El campo restricciones es obligatorio.'],
    'restricción larga' => [['restricciones' => "Una.\n".str_repeat('a', 501)], 'restricciones', 'Cada restricción puede tener como máximo 500 caracteres (línea 2).'],
]);

it('acepta el correo del sponsor vacío y lo guarda como null', function () {
    $this->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa(['patrocinador_correo' => '']))
        ->assertSessionHasNoErrors();

    expect(ActaConstitucion::query()->sole()->patrocinador['correo'])->toBeNull();
});

it('convierte el presupuesto, las fechas y las listas antes de guardarlos', function () {
    $this->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa([
        'presupuesto' => '1.234.567,8',
        'supuestos' => "  Uno.  \r\n\r\nDos.\n",
    ]))->assertSessionHasNoErrors();

    $acta = ActaConstitucion::query()->sole();

    expect($acta->presupuesto_preliminar_centavos)->toBe(123_456_780)
        ->and($acta->supuestos)->toBe(['Uno.', 'Dos.'])
        ->and($acta->fecha_inicio_preliminar->toDateString())->toBe('2027-03-15');
});
