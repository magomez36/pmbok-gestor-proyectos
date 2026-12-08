<?php

use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\PlanService;
use App\Services\Planificacion\ReglasPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 8: criterios de calidad y de aceptación (FR-024; data-model.md → planes_proyecto; research D-20).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-610']);
    PlanProyecto::factory()->create(['proyecto_id' => $this->proyecto->id, 'criterios_calidad' => [], 'criterios_aceptacion' => []]);
    Auth::login($this->gerente);
    $this->servicio = app(PlanService::class);
    $this->calidad = ['descripcion' => 'Disponibilidad', 'metrica' => 'Tiempo en línea mensual', 'objetivo' => '≥ 99 %'];
});

function plan(): PlanProyecto
{
    return PlanProyecto::query()->first();
}

it('añade criterios y completa el entregable solo con los dos tipos', function () {
    $this->servicio->agregarCriterio($this->proyecto, 'calidad', $this->calidad);

    expect(plan()->criterios_calidad)->toBe([$this->calidad])
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::CRITERIOS))->toBeFalse();

    $this->servicio->agregarCriterio($this->proyecto, 'aceptacion', ['descripcion' => 'El sponsor firma la aceptación.']);

    expect(plan()->criterios_aceptacion)->toBe([['descripcion' => 'El sponsor firma la aceptación.']])
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::CRITERIOS))->toBeTrue()
        ->and(Planificacion::registro('planificacion.criterio.creado')->datos['tipo'])->toBe('aceptacion')
        ->and(Planificacion::registro('planificacion.criterio.creado')->elemento_descripcion)->toBe('Plan de PRY-610');
});

it('edita un criterio por su posición con anterior y nuevo en la bitácora', function () {
    $this->servicio->agregarCriterio($this->proyecto, 'calidad', $this->calidad);
    $this->servicio->editarCriterio($this->proyecto, 'calidad', 0, 'Disponibilidad', [...$this->calidad, 'objetivo' => '≥ 99,5 %']);

    expect(plan()->criterios_calidad[0]['objetivo'])->toBe('≥ 99,5 %')
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.criterio.editado'))['criterio'][1]['objetivo'])->toBe('≥ 99,5 %');
});

it('avisa en lugar de editar o borrar si el criterio cambió en otra pestaña', function () {
    $this->servicio->agregarCriterio($this->proyecto, 'calidad', $this->calidad);
    $mensaje = ['criterio' => ['El criterio cambió mientras lo editabas: revisa la lista y vuelve a intentarlo.']];

    expect(Planificacion::errores(fn () => $this->servicio->editarCriterio($this->proyecto, 'calidad', 0, 'Otra cosa', $this->calidad)))->toBe($mensaje)
        ->and(Planificacion::errores(fn () => $this->servicio->eliminarCriterio($this->proyecto, 'calidad', 3, 'Disponibilidad')))->toBe($mensaje)
        ->and(plan()->criterios_calidad)->toHaveCount(1);
});

it('elimina un criterio y reabre el entregable', function () {
    $this->servicio->agregarCriterio($this->proyecto, 'calidad', $this->calidad);
    $this->servicio->agregarCriterio($this->proyecto, 'aceptacion', ['descripcion' => 'Firma.']);
    $this->servicio->eliminarCriterio($this->proyecto, 'aceptacion', 0, 'Firma.');

    expect(plan()->criterios_aceptacion)->toBe([])
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::CRITERIOS))->toBeFalse()
        ->and(Planificacion::registro('planificacion.criterio.eliminado'))->not->toBeNull();
});

it('admite como mucho 30 criterios de cada tipo', function () {
    PlanProyecto::query()->update(['criterios_aceptacion' => array_fill(0, 30, ['descripcion' => 'x'])]);

    expect(Planificacion::errores(fn () => $this->servicio->agregarCriterio($this->proyecto, 'aceptacion', ['descripcion' => 'y'])))
        ->toBe(['criterio' => ['Hay como máximo 30 criterios de aceptación.']]);
});

it('necesita el plan y lo congela la aprobación', function () {
    PlanProyecto::query()->delete();

    expect(Planificacion::errores(fn () => $this->servicio->agregarCriterio($this->proyecto, 'calidad', $this->calidad)))
        ->toBe(['planificacion' => ['Elige antes el enfoque de desarrollo: con él se crea el plan del proyecto.']]);

    PlanProyecto::factory()->aprobado()->create(['proyecto_id' => $this->proyecto->id]);

    expect(Planificacion::errores(fn () => $this->servicio->agregarCriterio($this->proyecto, 'calidad', $this->calidad)))
        ->toBe(['planificacion' => [ReglasPlanificacion::MENSAJE_APROBADA]]);
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->agregarCriterio($this->proyecto, 'calidad', $this->calidad))->toThrow(RuntimeException::class)
        ->and(plan()->criterios_calidad)->toBe([]);
});
