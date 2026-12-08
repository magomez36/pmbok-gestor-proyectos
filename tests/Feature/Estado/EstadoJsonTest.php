<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\EstadoDependencia;
use App\Services\Estado\VerificadorBaseDatos;

function simularBaseDatos(Disponibilidad $disponibilidad, ?int $latencia = null): void
{
    app()->instance(VerificadorBaseDatos::class, new class($disponibilidad, $latencia) implements VerificadorBaseDatos
    {
        public function __construct(private Disponibilidad $disponibilidad, private ?int $latencia) {}

        public function verificar(): EstadoDependencia
        {
            return new EstadoDependencia('base_datos', 'Base de datos', $this->disponibilidad, $this->latencia);
        }
    });
}

it('responde 200 con el contrato JSON cuando todo está operativo', function () {
    simularBaseDatos(Disponibilidad::Operativa, 3);

    $this->getJson('/estado.json')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/json')
        ->assertExactJsonStructure([
            'aplicacion', 'version', 'commit', 'entorno', 'comprobado_en', 'estado',
            'dependencias' => [['nombre', 'estado', 'latencia_ms']],
        ])
        ->assertJsonPath('estado', 'operativo')
        ->assertJsonPath('version', config('app.version'))
        ->assertJsonPath('dependencias.0.nombre', 'base_datos')
        ->assertJsonPath('dependencias.0.estado', 'operativa')
        ->assertJsonPath('dependencias.0.latencia_ms', 3);
});

it('informa la fecha de comprobación en ISO 8601 UTC', function () {
    simularBaseDatos(Disponibilidad::Operativa, 3);

    expect($this->getJson('/estado.json')->json('comprobado_en'))
        ->toMatch('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/');
});

it('responde 503 y degradado cuando la base de datos no está disponible', function () {
    simularBaseDatos(Disponibilidad::NoDisponible);

    $this->getJson('/estado.json')
        ->assertStatus(503)
        ->assertJsonPath('estado', 'degradado')
        ->assertJsonPath('dependencias.0.estado', 'no_disponible')
        ->assertJsonPath('dependencias.0.latencia_ms', null);
});

it('solo admite GET', function () {
    $this->postJson('/estado.json')->assertStatus(405);
});
