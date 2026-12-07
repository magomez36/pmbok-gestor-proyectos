<?php

use App\Models\DefinicionEntregable;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Portafolio\CatalogoEntregablesService;
use App\Services\Portafolio\Fases\MotorFases;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 5: el Superadmin configura los entregables de cada fase, con auditoría
// (FR-012, FR-014; research D-04, D-12; data-model.md → definiciones_entregables).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Auth::login(User::factory()->superadmin()->create());
    $this->servicio = app(CatalogoEntregablesService::class);
});

function definicionNueva(array $cambios = []): array
{
    return [
        'fase' => 'inicio',
        'nombre' => 'Reunión de arranque',
        'descripcion' => 'Reunión con el equipo y los interesados clave para presentar el proyecto.',
        'dominios' => ['equipo', 'interesados'],
        'obligatorio' => true,
        'orden' => 30,
        ...$cambios,
    ];
}

it('crea un entregable manual y activo con una clave propia, y lo registra', function () {
    $definicion = $this->servicio->crear(definicionNueva());

    expect($definicion->clave)->toMatch('/^personalizado\.[0-9a-z]{26}$/')
        ->and($definicion->fase)->toBe(Fase::Inicio)
        ->and($definicion->modo)->toBe(ModoCumplimiento::Manual)
        ->and($definicion->spec)->toBeNull()
        ->and($definicion->activo)->toBeTrue()
        ->and($definicion->obligatorio)->toBeTrue()
        ->and($definicion->dominios)->toBe([DominioDesempeno::Interesados, DominioDesempeno::Equipo])
        ->and($definicion->orden)->toBe(30);

    $registro = RegistroAuditoria::query()->sole();
    expect($registro->accion)->toBe('portafolio.definicion_entregable.creada')
        ->and($registro->proyecto_id)->toBeNull()
        ->and($registro->elemento_tipo)->toBe('Definición de entregable')
        ->and($registro->elemento_descripcion)->toBe('Reunión de arranque · Inicio')
        ->and(collect($registro->cambios)->pluck('campo')->all())->toEqualCanonicalizing(['clave', 'fase', 'nombre', 'descripcion', 'dominios', 'obligatorio', 'activo', 'modo', 'orden']);
});

it('pone el entregable al final de su fase si no se indica el orden', function () {
    $definicion = $this->servicio->crear(definicionNueva(['orden' => null]));

    expect($definicion->orden)->toBe(30);
});

it('edita nombre, descripción, dominios, obligatoriedad, actividad y orden sin cambiar la fase ni el modo', function () {
    $definicion = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

    $this->servicio->actualizar($definicion, [
        'nombre' => 'Acta de constitución firmada',
        'descripcion' => $definicion->descripcion,
        'dominios' => ['interesados'],
        'obligatorio' => false,
        'activo' => false,
        'orden' => 5,
        'fase' => 'cierre',
        'modo' => 'manual',
    ]);

    $definicion->refresh();
    expect($definicion->nombre)->toBe('Acta de constitución firmada')
        ->and($definicion->dominios)->toBe([DominioDesempeno::Interesados])
        ->and($definicion->obligatorio)->toBeFalse()
        ->and($definicion->activo)->toBeFalse()
        ->and($definicion->orden)->toBe(5)
        ->and($definicion->fase)->toBe(Fase::Inicio)
        ->and($definicion->modo)->toBe(ModoCumplimiento::Automatico);

    $registro = RegistroAuditoria::query()->sole();
    expect($registro->accion)->toBe('portafolio.definicion_entregable.editada')
        ->and(collect($registro->cambios)->pluck('campo')->all())->toEqualCanonicalizing(['nombre', 'dominios', 'obligatorio', 'activo', 'orden']);
});

it('no registra nada si no cambia nada', function () {
    $definicion = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

    $this->servicio->actualizar($definicion, [
        'nombre' => $definicion->nombre, 'descripcion' => $definicion->descripcion,
        'dominios' => ['interesados', 'enfoque_ciclo_vida'],
        'obligatorio' => $definicion->obligatorio, 'activo' => $definicion->activo, 'orden' => $definicion->orden,
    ]);

    expect(RegistroAuditoria::query()->get()->map(fn ($r) => $r->cambios)->all())->toBe([]);
});

it('el cambio de obligatoriedad se refleja al momento en los proyectos de esa fase', function () {
    $proyecto = Proyecto::factory()->create();
    $motor = app(MotorFases::class);
    expect($motor->estado($proyecto)->faltantes)->toHaveCount(2);

    $nueva = $this->servicio->crear(definicionNueva());
    expect($motor->estado($proyecto)->faltantes)->toHaveCount(3);

    $this->servicio->actualizar($nueva, ['nombre' => $nueva->nombre, 'descripcion' => $nueva->descripcion, 'dominios' => ['equipo'], 'obligatorio' => false, 'activo' => true, 'orden' => 30]);
    expect($motor->estado($proyecto)->faltantes)->toHaveCount(2);
});

it('no guarda la definición si la bitácora falla', function () {
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    expect(fn () => $this->servicio->crear(definicionNueva()))->toThrow(RuntimeException::class)
        ->and(DefinicionEntregable::query()->where('nombre', 'Reunión de arranque')->exists())->toBeFalse();
});

it('agrupa las definiciones por fase, en orden, incluidas las inactivas', function () {
    DefinicionEntregable::factory()->inactivo()->create(['nombre' => 'Retirado', 'orden' => 99]);

    $porFase = $this->servicio->porFase();

    expect(array_keys($porFase))->toBe(['inicio', 'planificacion', 'ejecucion', 'seguimiento_control', 'cierre'])
        ->and($porFase['inicio']->pluck('nombre')->all())->toBe(['Acta de constitución aprobada por el sponsor', 'Registro de interesados con su poder e interés', 'Retirado'])
        ->and($porFase['planificacion'])->toHaveCount(9);
});
