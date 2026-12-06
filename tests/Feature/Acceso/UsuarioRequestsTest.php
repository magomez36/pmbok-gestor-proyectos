<?php

use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    Notification::fake();
    $this->superadmin = User::factory()->superadmin()->create();
    $this->actingAs($this->superadmin);
});

it('valida el alta con mensajes en español', function (array $datos, string $campo, string $mensaje) {
    $this->post('/usuarios', [...['name' => 'Ana', 'email' => 'ana@pmbok.local', 'rol' => 'administrador'], ...$datos])
        ->assertSessionHasErrors([$campo => $mensaje]);
})->with([
    'nombre vacío' => [['name' => ''], 'name', 'El campo nombre es obligatorio.'],
    'nombre largo' => [['name' => str_repeat('a', 121)], 'name', 'El campo nombre no debe tener más de 120 caracteres.'],
    'correo vacío' => [['email' => ''], 'email', 'El campo correo es obligatorio.'],
    'correo sin formato' => [['email' => 'ana'], 'email', 'El campo correo debe ser una dirección de correo válida.'],
    'correo largo' => [['email' => str_repeat('a', 246).'@pmbok.ec'], 'email', 'El campo correo no debe tener más de 254 caracteres.'],
    'rol vacío' => [['rol' => ''], 'rol', 'El campo rol es obligatorio.'],
    'rol inexistente' => [['rol' => 'dios'], 'rol', 'El valor elegido en rol no es válido.'],
]);

it('rechaza un correo repetido sin distinguir mayúsculas', function () {
    User::factory()->create(['email' => 'ana@pmbok.local']);

    $this->post('/usuarios', ['name' => 'Ana', 'email' => 'ANA@PMBOK.local', 'rol' => 'administrador'])
        ->assertSessionHasErrors(['email' => 'Ya existe un usuario con este correo.']);
});

it('rechaza el correo de un usuario desactivado', function () {
    User::factory()->desactivado()->create(['email' => 'ana@pmbok.local']);

    $this->post('/usuarios', ['name' => 'Ana', 'email' => 'ana@pmbok.local', 'rol' => 'administrador'])
        ->assertSessionHasErrors('email');
});

it('en la edición el correo propio no cuenta como repetido, pero el de otro sí', function () {
    $usuario = User::factory()->create(['email' => 'ana@pmbok.local']);
    User::factory()->create(['email' => 'otro@pmbok.local']);

    $this->put("/usuarios/{$usuario->getKey()}", ['name' => 'Ana', 'email' => 'ANA@pmbok.local', 'rol' => 'administrador'])
        ->assertSessionHasNoErrors();

    $this->put("/usuarios/{$usuario->getKey()}", ['name' => 'Ana', 'email' => 'otro@pmbok.local', 'rol' => 'administrador'])
        ->assertSessionHasErrors(['email' => 'Ya existe un usuario con este correo.']);
});

it('valida los filtros del listado', function () {
    $this->get('/usuarios?rol=dios&estado=borrado')->assertSessionHasErrors(['rol', 'estado']);
});
