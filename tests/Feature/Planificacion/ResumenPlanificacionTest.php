<?php

use App\Models\DefinicionEntregable;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Planificacion\ResumenPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, FR-031: resumen de la planificación con los entregables de la fase, su estado, el motivo y la pantalla.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    Auth::login($this->gerente);
    $this->resumen = app(ResumenPlanificacion::class);
});

it('lista los nueve entregables con su estado, motivo y pantalla', function () {
    $resumen = $this->resumen->para($this->proyecto);

    expect($resumen['total'])->toBe(9)
        ->and($resumen['completos'])->toBe(0)
        ->and($resumen['aprobadaEn'])->toBeNull()
        ->and($resumen['entregables'][0])->toMatchArray(['clave' => Planificacion::ENFOQUE, 'nombre' => 'Enfoque de desarrollo elegido', 'completo' => false, 'motivo' => 'Falta elegir el enfoque de desarrollo.', 'url' => route('planificacion.enfoque.edit', $this->proyecto)])
        ->and($resumen['entregables'][8]['url'])->toBe(route('planificacion.aprobacion.create', $this->proyecto));
});

it('no enlaza la aprobación a quien solo consulta, y tras aprobar enlaza el historial de líneas base', function () {
    expect($this->resumen->para($this->proyecto, false)['entregables'][8]['url'])->toBeNull();

    Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);
    $resumen = $this->resumen->para($this->proyecto, false);

    expect($resumen['completos'])->toBe(9)
        ->and($resumen['aprobadaEn'])->not->toBeNull()
        ->and($resumen['entregables'][8]['url'])->toBe(route('control.lineas-base.index', $this->proyecto));
});

it('incluye los entregables manuales activos de la fase y no los inactivos', function () {
    DefinicionEntregable::factory()->create(['clave' => 'personalizado.uno', 'fase' => Fase::Planificacion, 'nombre' => 'Plan de pruebas', 'modo' => ModoCumplimiento::Manual, 'activo' => true, 'orden' => 100]);
    DefinicionEntregable::factory()->create(['clave' => 'personalizado.dos', 'fase' => Fase::Planificacion, 'nombre' => 'Inactivo', 'modo' => ModoCumplimiento::Manual, 'activo' => false, 'orden' => 101]);

    $resumen = $this->resumen->para($this->proyecto);

    expect($resumen['total'])->toBe(10)
        ->and(end($resumen['entregables']))->toMatchArray(['nombre' => 'Plan de pruebas', 'motivo' => 'Lo marca el gerente desde el detalle del proyecto.', 'url' => route('proyectos.show', $this->proyecto)]);
});
