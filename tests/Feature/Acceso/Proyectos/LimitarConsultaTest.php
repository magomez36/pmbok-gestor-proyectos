<?php

use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Tests\Feature\Acceso\Dobles\ProyectoDePrueba;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    $this->gerente = User::factory()->gerente()->create();
    $otro = User::factory()->gerente()->create();

    ProyectoDePrueba::query()->create(['nombre' => 'Mío 1', 'gerente_id' => (string) $this->gerente->getKey()]);
    ProyectoDePrueba::query()->create(['nombre' => 'Mío 2', 'gerente_id' => (string) $this->gerente->getKey()]);
    ProyectoDePrueba::query()->create(['nombre' => 'Ajeno', 'gerente_id' => (string) $otro->getKey()]);
    ProyectoDePrueba::query()->create(['nombre' => 'Sin gerente', 'gerente_id' => null]);

    $this->acceso = app(AccesoProyectos::class);
});

function nombresVisibles(AccesoProyectos $acceso, User $usuario, string $campo = 'gerente_id'): array
{
    return $acceso->limitarConsulta(ProyectoDePrueba::query(), $usuario, $campo)->orderBy('nombre')->pluck('nombre')->all();
}

it('devuelve todos los proyectos al Superadmin', function () {
    expect(nombresVisibles($this->acceso, User::factory()->superadmin()->create()))
        ->toBe(['Ajeno', 'Mío 1', 'Mío 2', 'Sin gerente']);
});

it('devuelve a un gerente solo sus proyectos', function () {
    expect(nombresVisibles($this->acceso, $this->gerente))->toBe(['Mío 1', 'Mío 2']);
});

it('no devuelve nada a un usuario desactivado', function () {
    $this->gerente->update(['activo' => false]);

    expect(nombresVisibles($this->acceso, $this->gerente))->toBe([])
        ->and(nombresVisibles($this->acceso, User::factory()->superadmin()->desactivado()->create()))->toBe([]);
});

it('admite un campo de gerente con otro nombre', function () {
    (new ProyectoDePrueba)->forceFill(['nombre' => 'Delegado', 'responsable_id' => (string) $this->gerente->getKey()])->save();

    expect(nombresVisibles($this->acceso, $this->gerente, 'responsable_id'))->toBe(['Delegado']);
});
