<?php

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\ReglasPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, FR-001 y FR-002; research D-07, D-08: cuándo se puede cambiar cada parte de la planificación y la
// transacción común de todos los cambios.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-600']);
    Auth::login($this->gerente);
    $this->reglas = app(ReglasPlanificacion::class);
});

describe('impedimentos', function () {
    it('no pone impedimentos a un proyecto en curso en Planificación sin aprobar', function () {
        expect($this->reglas->paraPlan($this->proyecto))->toBeNull()
            ->and($this->reglas->paraVivo($this->proyecto))->toBeNull()
            ->and($this->reglas->estaAprobada($this->proyecto))->toBeFalse();
    });

    it('solo deja cambiar el plan en la fase de Planificación', function (Fase $fase) {
        $proyecto = Proyecto::factory()->enFase($fase)->create();

        expect($this->reglas->paraPlan($proyecto))->toBe("El proyecto está en la fase de {$fase->etiqueta()}: el enfoque, el alcance, el cronograma, el presupuesto y los criterios solo se cambian en la fase de Planificación.")
            ->and($this->reglas->paraVivo($proyecto))->toBeNull();
    })->with([Fase::Inicio, Fase::Ejecucion, Fase::SeguimientoControl, Fase::Cierre]);

    it('congela el plan cuando la planificación está aprobada, en cualquier fase', function (Fase $fase) {
        $proyecto = Proyecto::factory()->enFase($fase)->create();
        PlanProyecto::factory()->aprobado()->create(['proyecto_id' => $proyecto->id]);

        expect($this->reglas->estaAprobada($proyecto))->toBeTrue()
            ->and($this->reglas->paraPlan($proyecto))->toBe(ReglasPlanificacion::MENSAJE_APROBADA)
            ->and($this->reglas->paraVivo($proyecto))->toBeNull();
    })->with([Fase::Planificacion, Fase::Ejecucion]);

    it('no deja cambiar nada en un proyecto cerrado', function () {
        $proyecto = Proyecto::factory()->cerrado()->create();

        expect($this->reglas->paraPlan($proyecto))->toBe(ReglasPlanificacion::MENSAJE_CERRADO)
            ->and($this->reglas->paraVivo($proyecto))->toBe(ReglasPlanificacion::MENSAJE_CERRADO)
            ->and($this->reglas->impedimento($proyecto, ReglasPlanificacion::VIVO))->toBe(ReglasPlanificacion::MENSAJE_CERRADO);
    });

    it('permite trabajar con el proyecto en pausa', function () {
        $proyecto = Proyecto::factory()->enFase(Fase::Planificacion)->enPausa()->create();

        expect($this->reglas->paraPlan($proyecto))->toBeNull();
    });
});

describe('cambiar', function () {
    it('ejecuta la operación con el proyecto releído y devuelve su resultado', function () {
        $resultado = $this->reglas->cambiar($this->proyecto->id, ReglasPlanificacion::PLAN, fn (Proyecto $releido) => $releido->codigo);

        expect($resultado)->toBe('PRY-600');
    });

    it('comprueba el impedimento con el proyecto leído dentro de la transacción', function () {
        // Otra pestaña cierra el proyecto después de que la página se cargó.
        Proyecto::query()->whereKey($this->proyecto->id)->update(['estado' => EstadoProyecto::Cerrado->value, 'cerrado_en' => now()]);
        $ejecutada = false;

        $errores = Planificacion::errores(fn () => $this->reglas->cambiar($this->proyecto->id, ReglasPlanificacion::VIVO, function () use (&$ejecutada) {
            $ejecutada = true;
        }));

        expect($errores)->toBe(['planificacion' => [ReglasPlanificacion::MENSAJE_CERRADO]])
            ->and($ejecutada)->toBeFalse();
    });

    it('deshace todo si algo falla dentro de la operación', function () {
        expect(fn () => $this->reglas->cambiar($this->proyecto->id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) {
            PlanProyecto::factory()->create(['proyecto_id' => $proyecto->id]);
            throw new RuntimeException('Fallo a mitad');
        }))->toThrow(RuntimeException::class)
            ->and(PlanProyecto::query()->count())->toBe(0);
    });

    it('sincroniza los entregables de la fase al terminar', function () {
        $this->reglas->cambiar($this->proyecto->id, ReglasPlanificacion::PLAN, function (Proyecto $proyecto) {
            PlanProyecto::factory()->create(['proyecto_id' => $proyecto->id]);
        });

        expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::ENFOQUE))->toBeTrue()
            ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::CRITERIOS))->toBeTrue();
    });

    it('rechaza un grupo de reglas desconocido', function () {
        $this->reglas->impedimento($this->proyecto, 'otro');
    })->throws(InvalidArgumentException::class);
});
