<?php

use App\Models\AsignacionRaci;
use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\Fase;
use App\Models\Enums\RolRaci;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\MiembroEquipo;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\AlcanceService;
use App\Services\Planificacion\RaciService;
use App\Services\Planificacion\ReglasPlanificacion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 5: matriz RACI (FR-018, FR-019; data-model.md → asignaciones_raci; research D-02).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-607']);
    PlanProyecto::factory()->enfoque(EnfoqueDesarrollo::Predictivo)->create(['proyecto_id' => $this->proyecto->id]);
    $id = ['proyecto_id' => $this->proyecto->id];
    $this->portal = ElementoAlcance::factory()->create([...$id, 'codigo' => '1', 'nombre' => 'Portal', 'orden' => 1]);
    $this->app_ = ElementoAlcance::factory()->create([...$id, 'codigo' => '2', 'nombre' => 'App', 'orden' => 2]);
    ElementoAlcance::factory()->hijoDe($this->portal)->create();
    $this->ana = MiembroEquipo::factory()->create([...$id, 'nombre' => 'Ana']);
    $this->luis = MiembroEquipo::factory()->create([...$id, 'nombre' => 'Luis']);
    Auth::login($this->gerente);
    $this->servicio = app(RaciService::class);
});

it('arma la matriz con los elementos de primer nivel en filas y el equipo en columnas', function () {
    AsignacionRaci::factory()->create(['proyecto_id' => $this->proyecto->id, 'elemento_alcance_id' => $this->portal->id, 'miembro_id' => $this->ana->id, 'rol' => RolRaci::Aprobador]);
    $baja = MiembroEquipo::factory()->dadoDeBaja()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Beto']);
    MiembroEquipo::factory()->dadoDeBaja()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Carla']);
    AsignacionRaci::factory()->create(['proyecto_id' => $this->proyecto->id, 'elemento_alcance_id' => $this->app_->id, 'miembro_id' => $baja->id, 'rol' => RolRaci::Informado]);

    $matriz = $this->servicio->matriz($this->proyecto);

    expect($matriz['miembros']->pluck('nombre')->all())->toBe(['Ana', 'Beto', 'Luis'])
        ->and(array_map(fn ($fila) => $fila['elemento']->codigo, $matriz['filas']))->toBe(['1', '2'])
        ->and($matriz['filas'][0]['roles'][$this->ana->id])->toBe(RolRaci::Aprobador)
        ->and($matriz['filas'][0]['faltante'])->toBe('falta un Responsable')
        ->and($matriz['filas'][1]['faltante'])->toBe('falta el Aprobador y un Responsable');
});

it('guarda los roles de una fila, los cambia y los quita, con anterior y nuevo en la bitácora', function () {
    $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador, $this->luis->id => RolRaci::Responsable]);
    $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador, $this->luis->id => null]);

    expect(AsignacionRaci::query()->count())->toBe(1)
        ->and(Planificacion::cuenta('planificacion.raci.actualizada'))->toBe(2)
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.raci.actualizada')))->toBe([
            'roles' => [['Ana' => 'A', 'Luis' => 'R'], ['Ana' => 'A']],
        ])
        ->and(Planificacion::registro('planificacion.raci.actualizada')->elemento_descripcion)->toBe('1 Portal (PRY-607)');
});

it('no escribe en la bitácora si los roles no cambian', function () {
    $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador]);
    $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador, $this->luis->id => null]);

    expect(Planificacion::cuenta('planificacion.raci.actualizada'))->toBe(1);
});

it('admite como máximo un Aprobador y solo miembros del proyecto', function () {
    expect(Planificacion::errores(fn () => $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador, $this->luis->id => RolRaci::Aprobador])))
        ->toBe(['roles' => ['Cada elemento tiene como máximo un Aprobador.']])
        ->and(Planificacion::errores(fn () => $this->servicio->guardar($this->portal, [MiembroEquipo::factory()->create()->id => RolRaci::Responsable])))
        ->toBe(['roles' => ['Elige miembros del equipo de este proyecto.']]);
});

it('solo admite elementos de primer nivel', function () {
    $hijo = ElementoAlcance::query()->whereNotNull('padre_id')->first();

    expect(Planificacion::errores(fn () => $this->servicio->guardar($hijo, [$this->ana->id => RolRaci::Aprobador])))
        ->toBe(['raci' => ['La matriz RACI solo tiene los elementos de primer nivel del alcance.']]);
});

it('completa el entregable con todas las filas completas y lo reabre al añadir un elemento de primer nivel', function () {
    $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador, $this->luis->id => RolRaci::Responsable]);

    expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::RACI))->toBeFalse();

    $this->servicio->guardar($this->app_, [$this->ana->id => RolRaci::Responsable, $this->luis->id => RolRaci::Aprobador]);

    expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::RACI))->toBeTrue();

    app(AlcanceService::class)->crear($this->proyecto, Planificacion::datosDeElemento(['codigo' => '3', 'tipo' => TipoElementoAlcance::Entregable]));

    expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::RACI))->toBeFalse();
});

it('se puede cambiar en cualquier fase salvo con el proyecto cerrado', function () {
    $this->proyecto->forceFill(['fase' => Fase::Ejecucion])->save();
    PlanProyecto::query()->update(['aprobado_en' => now()]);

    $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador]);
    expect(AsignacionRaci::query()->count())->toBe(1);

    $this->proyecto->forceFill(['estado' => 'cerrado', 'cerrado_en' => now()])->save();

    expect(Planificacion::errores(fn () => $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Responsable])))
        ->toBe(['planificacion' => [ReglasPlanificacion::MENSAJE_CERRADO]]);
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->guardar($this->portal, [$this->ana->id => RolRaci::Aprobador]))->toThrow(RuntimeException::class)
        ->and(AsignacionRaci::query()->count())->toBe(0);
});
