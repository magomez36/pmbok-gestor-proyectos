<?php

use App\Models\Proyecto;
use App\Models\User;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 1: validación del alta y la edición de proyectos, con mensajes en español
// (FR-001, FR-003, FR-006; data-model.md → proyectos; contracts/rutas-http.md → "Portafolio").

beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create();
    $this->gerente = User::factory()->gerente()->create();
    $this->actingAs($this->superadmin);
});

function altaValida(User $gerente): array
{
    return ['codigo' => 'PRY-100', 'nombre' => 'Sistema de tutorías', 'descripcion' => '', 'gerente_id' => (string) $gerente->getKey()];
}

it('valida el alta con mensajes en español', function (array $datos, string $campo, string $mensaje) {
    $this->post('/proyectos', [...altaValida($this->gerente), ...$datos])
        ->assertSessionHasErrors([$campo => $mensaje]);
})->with([
    'código vacío' => [['codigo' => ''], 'codigo', 'El campo código es obligatorio.'],
    'código corto' => [['codigo' => 'AB'], 'codigo', 'El código debe tener de 3 a 20 caracteres: letras sin tildes, números y guiones.'],
    'código largo' => [['codigo' => str_repeat('A', 21)], 'codigo', 'El código debe tener de 3 a 20 caracteres: letras sin tildes, números y guiones.'],
    'código con espacios' => [['codigo' => 'PRY 100'], 'codigo', 'El código debe tener de 3 a 20 caracteres: letras sin tildes, números y guiones.'],
    'código con tilde' => [['codigo' => 'AÑO-1'], 'codigo', 'El código debe tener de 3 a 20 caracteres: letras sin tildes, números y guiones.'],
    'nombre vacío' => [['nombre' => '   '], 'nombre', 'El campo nombre es obligatorio.'],
    'nombre largo' => [['nombre' => str_repeat('a', 151)], 'nombre', 'El campo nombre no debe tener más de 150 caracteres.'],
    'descripción larga' => [['descripcion' => str_repeat('a', 2001)], 'descripcion', 'El campo descripción no debe tener más de 2000 caracteres.'],
    'sin gerente' => [['gerente_id' => ''], 'gerente_id', 'Elige un gerente de proyecto activo.'],
    'gerente inexistente' => [['gerente_id' => '0123456789abcdef01234567'], 'gerente_id', 'Elige un gerente de proyecto activo.'],
    'gerente con formato raro' => [['gerente_id' => ['a']], 'gerente_id', 'Elige un gerente de proyecto activo.'],
]);

it('acepta un código en minúsculas y con espacios alrededor, y lo guarda normalizado', function () {
    $this->post('/proyectos', [...altaValida($this->gerente), 'codigo' => '  pry-100 '])->assertSessionHasNoErrors();

    expect(Proyecto::query()->sole()->codigo)->toBe('PRY-100');
});

it('rechaza un código repetido sin distinguir mayúsculas', function () {
    Proyecto::factory()->create(['codigo' => 'PRY-100']);

    $this->post('/proyectos', [...altaValida($this->gerente), 'codigo' => 'pry-100'])
        ->assertSessionHasErrors(['codigo' => 'Ya existe un proyecto con el código PRY-100.']);
});

it('rechaza como gerente a un Superadmin o a un gerente desactivado', function (string $caso) {
    $usuario = $caso === 'superadmin' ? $this->superadmin : User::factory()->gerente()->desactivado()->create();

    $this->post('/proyectos', [...altaValida($this->gerente), 'gerente_id' => (string) $usuario->getKey()])
        ->assertSessionHasErrors(['gerente_id' => 'Elige un gerente de proyecto activo.']);
})->with(['superadmin', 'desactivado']);

it('valida la edición: el estado solo puede ser En curso o En pausa', function (mixed $estado) {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();

    $this->put("/proyectos/{$proyecto->id}", ['nombre' => 'Nuevo', 'descripcion' => '', 'gerente_id' => $proyecto->gerente_id, 'estado' => $estado])
        ->assertSessionHasErrors(['estado' => 'Elige si el proyecto está en curso o en pausa.']);
})->with(['cerrado', 'borrado', '']);

it('en la edición ignora el código y deja mantener un gerente que se desactivó', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->gerente->update(['activo' => false]);

    $this->put("/proyectos/{$proyecto->id}", ['codigo' => 'OTRO-1', 'nombre' => 'Nuevo', 'descripcion' => '', 'gerente_id' => $proyecto->gerente_id, 'estado' => 'en_curso'])
        ->assertSessionHasNoErrors();

    expect($proyecto->refresh()->codigo)->toBe('PRY-100')
        ->and($proyecto->nombre)->toBe('Nuevo');
});

it('en la edición no deja cambiar a un gerente desactivado', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    $otro = User::factory()->gerente()->desactivado()->create();

    $this->put("/proyectos/{$proyecto->id}", ['nombre' => 'Nuevo', 'descripcion' => '', 'gerente_id' => (string) $otro->getKey(), 'estado' => 'en_curso'])
        ->assertSessionHasErrors(['gerente_id' => 'Elige un gerente de proyecto activo.']);
});
