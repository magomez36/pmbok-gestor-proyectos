<?php

use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Planificacion\PlanService;
use App\Services\Planificacion\ReglasPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 1: enfoque de desarrollo (FR-004, FR-001, FR-002, FR-003; data-model.md → planes_proyecto).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-601']);
    Auth::login($this->gerente);
    $this->servicio = app(PlanService::class);
});

function enfoque(EnfoqueDesarrollo $enfoque = EnfoqueDesarrollo::Agil, string $justificacion = 'Los requisitos se descubrirán con los usuarios.'): array
{
    return ['enfoque' => $enfoque, 'justificacion_enfoque' => $justificacion];
}

it('crea el plan con el enfoque, sin criterios ni aprobación, y completa el entregable en la misma operación', function () {
    $plan = $this->servicio->guardarEnfoque($this->proyecto, enfoque());
    $registro = Planificacion::registro('planificacion.enfoque.guardado');

    expect($plan->enfoque)->toBe(EnfoqueDesarrollo::Agil)
        ->and($plan->criterios_calidad)->toBe([])
        ->and($plan->criterios_aceptacion)->toBe([])
        ->and($plan->aprobado_en)->toBeNull()
        ->and(PlanProyecto::query()->count())->toBe(1)
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::ENFOQUE))->toBeTrue()
        ->and($registro->proyecto_id)->toBe($this->proyecto->id)
        ->and($registro->elemento_descripcion)->toBe('Plan de PRY-601')
        ->and(Planificacion::cambios($registro))->toBe([
            'enfoque' => [null, 'agil'],
            'justificacion_enfoque' => [null, 'Los requisitos se descubrirán con los usuarios.'],
        ]);
});

it('cambia el enfoque con el valor anterior y el nuevo en la bitácora', function () {
    $this->servicio->guardarEnfoque($this->proyecto, enfoque());
    $this->servicio->guardarEnfoque($this->proyecto, enfoque(EnfoqueDesarrollo::Hibrido));

    expect(PlanProyecto::query()->first()->enfoque)->toBe(EnfoqueDesarrollo::Hibrido)
        ->and(Planificacion::cuenta('planificacion.enfoque.guardado'))->toBe(2)
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.enfoque.guardado')))->toBe(['enfoque' => ['agil', 'hibrido']]);
});

it('no escribe en la bitácora si no cambia nada', function () {
    $this->servicio->guardarEnfoque($this->proyecto, enfoque());
    $this->servicio->guardarEnfoque($this->proyecto, enfoque());

    expect(Planificacion::cuenta('planificacion.enfoque.guardado'))->toBe(1);
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->guardarEnfoque($this->proyecto, enfoque()))->toThrow(RuntimeException::class)
        ->and(PlanProyecto::query()->count())->toBe(0)
        ->and(RegistroAuditoria::query()->count())->toBe(0);
});

it('no guarda nada si falla el entregable', function () {
    Planificacion::hacerFallarLosEntregables();

    expect(fn () => $this->servicio->guardarEnfoque($this->proyecto, enfoque()))->toThrow(RuntimeException::class)
        ->and(PlanProyecto::query()->count())->toBe(0);
});

it('solo cambia el enfoque en Planificación y sin aprobar', function () {
    $inicio = Proyecto::factory()->paraGerente($this->gerente)->create();

    expect(Planificacion::errores(fn () => $this->servicio->guardarEnfoque($inicio, enfoque())))
        ->toHaveKey('planificacion');

    PlanProyecto::factory()->aprobado()->create(['proyecto_id' => $this->proyecto->id]);

    expect(Planificacion::errores(fn () => $this->servicio->guardarEnfoque($this->proyecto, enfoque())))
        ->toBe(['planificacion' => [ReglasPlanificacion::MENSAJE_APROBADA]]);
});

it('señala los elementos del alcance que no encajan con el enfoque elegido', function () {
    $this->servicio->guardarEnfoque($this->proyecto, enfoque(EnfoqueDesarrollo::Predictivo));
    ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => '1', 'tipo' => TipoElementoAlcance::Entregable]);
    $epica = ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'E1', 'tipo' => TipoElementoAlcance::Epica]);

    expect($this->servicio->elementosQueNoEncajan($this->proyecto)->pluck('id')->all())->toBe([$epica->id]);

    $this->servicio->guardarEnfoque($this->proyecto, enfoque(EnfoqueDesarrollo::Hibrido));

    expect($this->servicio->elementosQueNoEncajan($this->proyecto))->toBeEmpty();
});
