<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Illuminate\Support\Facades\Gate;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003: autorización sobre el modelo Proyecto (research D-14; FR-007 a FR-010, FR-018, FR-020).

beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create();
    $this->gerente = User::factory()->gerente()->create();
    $this->otroGerente = User::factory()->gerente()->create();
    $this->desactivado = User::factory()->gerente()->desactivado()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
});

/**
 * @return array{bool, int|null, string|null}
 */
function decision(User $usuario, string $habilidad, mixed $argumento): array
{
    $respuesta = Gate::forUser($usuario)->inspect($habilidad, $argumento);

    // Un deny() sin código es un 403 al autorizar (Gate::authorize).
    return [$respuesta->allowed(), $respuesta->denied() ? ($respuesta->status() ?? 403) : null, $respuesta->message()];
}

it('deja listar a cualquier usuario activo y crear solo al Superadmin', function () {
    expect(Gate::forUser($this->superadmin)->allows('viewAny', Proyecto::class))->toBeTrue()
        ->and(Gate::forUser($this->gerente)->allows('viewAny', Proyecto::class))->toBeTrue()
        ->and(Gate::forUser($this->desactivado)->allows('viewAny', Proyecto::class))->toBeFalse()
        ->and(Gate::forUser($this->superadmin)->allows('create', Proyecto::class))->toBeTrue()
        ->and(Gate::forUser($this->gerente)->allows('create', Proyecto::class))->toBeFalse();
});

it('aplica la matriz de acceso de la 002 a cada habilidad del proyecto', function (string $habilidad, array $superadmin, array $propio, array $ajeno) {
    expect(decision($this->superadmin, $habilidad, $this->proyecto))->toBe($superadmin)
        ->and(decision($this->gerente, $habilidad, $this->proyecto))->toBe($propio)
        ->and(decision($this->otroGerente, $habilidad, $this->proyecto))->toBe($ajeno)
        ->and(decision($this->desactivado, $habilidad, $this->proyecto)[0])->toBeFalse();
})->with([
    'ver' => ['view', [true, null, null], [true, null, null], [false, 404, null]],
    'administrar (datos generales y gerente)' => ['administrar', [true, null, null], [false, 403, AccesoProyectos::MENSAJE_SOLO_SUPERADMIN], [false, 404, null]],
    'cambiar de fase' => ['cambiarFase', [false, 403, AccesoProyectos::MENSAJE_SOLO_LECTURA], [true, null, null], [false, 404, null]],
    'gestionar entregables' => ['gestionarEntregables', [false, 403, AccesoProyectos::MENSAJE_SOLO_LECTURA], [true, null, null], [false, 404, null]],
]);

it('no deja administrar un proyecto cerrado, ni siquiera al Superadmin', function () {
    $cerrado = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create();

    expect(decision($this->superadmin, 'administrar', $cerrado))->toBe([false, 403, 'El proyecto está cerrado: ya no admite cambios.'])
        ->and(decision($this->superadmin, 'view', $cerrado)[0])->toBeTrue();
});

it('deja ver al gerente nuevo y deja de dejar ver al anterior tras una reasignación', function () {
    $this->proyecto->update(['gerente_id' => (string) $this->otroGerente->getKey()]);

    expect(decision($this->otroGerente, 'cambiarFase', $this->proyecto)[0])->toBeTrue()
        ->and(decision($this->gerente, 'view', $this->proyecto))->toBe([false, 404, null]);
});

it('usa la misma regla en los Gates de la 002', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();

    expect(Gate::forUser($this->gerente)->allows('proyecto.gestionar', $proyecto))->toBeTrue()
        ->and(Gate::forUser($this->superadmin)->allows('proyecto.gestionar', $proyecto))->toBeFalse()
        ->and(Gate::forUser($this->otroGerente)->allows('proyecto.ver', $proyecto))->toBeFalse();
});
