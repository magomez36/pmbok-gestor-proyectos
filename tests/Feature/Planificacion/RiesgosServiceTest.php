<?php

use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\Fase;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\User;
use App\Services\Planificacion\BitacoraPlanificacion;
use App\Services\Planificacion\ReglasPlanificacion;
use App\Services\Planificacion\RiesgosService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 6: registro de riesgos (FR-020 a FR-022; data-model.md → riesgos; research D-03).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-608']);
    $this->ana = MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Ana']);
    Auth::login($this->gerente);
    $this->servicio = app(RiesgosService::class);
});

it('registra el primero como R-01, calcula la severidad, completa el entregable y lo deja en la bitácora', function () {
    $riesgo = $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id));

    expect($riesgo->codigo)->toBe('R-01')
        ->and($riesgo->severidad)->toBe(20)
        ->and($riesgo->estado)->toBe(EstadoRiesgo::Identificado)
        ->and($riesgo->seguimientos)->toBe([])
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::RIESGOS))->toBeTrue()
        ->and(Planificacion::registro('planificacion.riesgo.creado')->elemento_descripcion)->toBe('R-01 (PRY-608)')
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.riesgo.creado'))['severidad'])->toBe([null, 20]);
});

it('numera con el siguiente al mayor código del proyecto', function () {
    Riesgo::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'R-07']);
    Riesgo::factory()->create(['codigo' => 'R-20']); // de otro proyecto

    expect($this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id))->codigo)->toBe('R-08');
});

it('reintenta con el siguiente código si otro alta se adelantó', function () {
    Riesgo::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'R-01']);
    $servicio = new class(app(BitacoraPlanificacion::class), app(ReglasPlanificacion::class)) extends RiesgosService
    {
        private bool $primera = true;

        protected function siguienteCodigo(Proyecto $proyecto): string
        {
            if ($this->primera) {
                $this->primera = false;

                return 'R-01';
            }

            return parent::siguienteCodigo($proyecto);
        }
    };

    expect($servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id))->codigo)->toBe('R-02')
        ->and(Riesgo::query()->where('proyecto_id', $this->proyecto->id)->count())->toBe(2);
});

it('recalcula la severidad al editar sin tocar el estado ni el seguimiento', function () {
    $riesgo = $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id));
    Riesgo::query()->whereKey($riesgo->id)->update(['estado' => EstadoRiesgo::EnSeguimiento->value, 'seguimientos' => [['fecha' => '2027-03-01', 'estado' => 'en_seguimiento', 'nota' => 'x', 'registrado_por' => ['id' => null, 'nombre' => 'A']]]]);

    $this->servicio->actualizar($riesgo->fresh(), Planificacion::datosDeRiesgo($this->ana->id, ['probabilidad' => 2]));
    $riesgo = $riesgo->fresh();

    expect($riesgo->severidad)->toBe(10)
        ->and($riesgo->estado)->toBe(EstadoRiesgo::EnSeguimiento)
        ->and($riesgo->seguimientos)->toHaveCount(1)
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.riesgo.editado')))->toBe(['probabilidad' => [4, 2], 'severidad' => [20, 10]]);
});

it('valida el tipo con el catálogo y el responsable con el equipo del proyecto', function () {
    expect(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id, ['tipo' => 'climatico']))))
        ->toBe(['tipo' => ['Elige un tipo del catálogo de tipos de riesgo.']])
        ->and(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo(MiembroEquipo::factory()->create()->id))))
        ->toBe(['responsable_miembro_id' => ['Elige un miembro del equipo de este proyecto.']]);
});

it('lista de mayor a menor severidad y cuenta los de cada nivel', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id, ['probabilidad' => 1, 'impacto' => 2]));
    $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id));
    $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id, ['probabilidad' => 3, 'impacto' => 3]));

    expect($this->servicio->listar($this->proyecto)->pluck('severidad')->all())->toBe([20, 9, 2])
        ->and($this->servicio->porNivel($this->proyecto))->toBe(['alta' => 1, 'media' => 1, 'baja' => 1]);
});

it('no elimina un riesgo con seguimiento y elimina uno sin él, reabriendo el entregable', function () {
    $con = Riesgo::factory()->materializado()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'R-05']);

    expect(Planificacion::errores(fn () => $this->servicio->eliminar($con)))
        ->toBe(['riesgo' => ['No se puede eliminar: ya tiene seguimiento en Seguimiento y control. Si ya no aplica, ciérralo allí.']]);

    $con->delete();
    $riesgo = $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id));
    $this->servicio->eliminar($riesgo);

    expect(Riesgo::query()->count())->toBe(0)
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::RIESGOS))->toBeFalse();
});

it('se puede registrar en cualquier fase salvo con el proyecto cerrado', function () {
    $ejecucion = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
    $miembro = MiembroEquipo::factory()->create(['proyecto_id' => $ejecucion->id]);

    expect($this->servicio->crear($ejecucion, Planificacion::datosDeRiesgo($miembro->id))->codigo)->toBe('R-01');
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeRiesgo($this->ana->id)))->toThrow(RuntimeException::class)
        ->and(Riesgo::query()->count())->toBe(0);
});
