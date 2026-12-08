<?php

use App\Models\Comunicacion;
use App\Models\Enums\Fase;
use App\Models\Interesado;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inicio\InteresadosService;
use App\Services\Planificacion\ComunicacionesService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 7: plan de comunicaciones (FR-023; data-model.md → comunicaciones).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-609']);
    $this->rosa = Interesado::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Rosa Vega']);
    $this->marta = Interesado::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Marta Ríos']);
    Auth::login($this->gerente);
    $this->servicio = app(ComunicacionesService::class);
});

it('crea una comunicación, completa el entregable y la deja en la bitácora', function () {
    $comunicacion = $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->rosa->id, $this->marta->id]));

    expect($comunicacion->interesado_ids)->toBe([$this->rosa->id, $this->marta->id])
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::COMUNICACIONES))->toBeTrue()
        ->and(Planificacion::registro('planificacion.comunicacion.creada')->elemento_descripcion)->toBe('Informe de avance (PRY-609)');
});

it('impide borrar en Inicio a un interesado que forma parte de la audiencia', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->rosa->id]));

    expect(app(InteresadosService::class)->impedimentoParaEliminar($this->rosa))->not->toBeNull()
        ->and(app(InteresadosService::class)->impedimentoParaEliminar($this->marta))->toBeNull();
});

it('rechaza interesados de otro proyecto o repetidos y responsables ajenos', function () {
    $ajeno = Interesado::factory()->create();

    expect(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$ajeno->id]))))
        ->toBe(['interesado_ids' => ['Elige interesados del registro de este proyecto.']])
        ->and(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->rosa->id, $this->rosa->id]))))
        ->toBe(['interesado_ids' => ['Elige interesados del registro de este proyecto.']])
        ->and(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->rosa->id], ['responsable_miembro_id' => MiembroEquipo::factory()->create()->id]))))
        ->toBe(['responsable_miembro_id' => ['Elige un miembro del equipo de este proyecto.']]);
});

it('edita y elimina con anterior y nuevo en la bitácora y reabre el entregable', function () {
    $comunicacion = $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->rosa->id]));
    $this->servicio->actualizar($comunicacion, Planificacion::datosDeComunicacion([$this->rosa->id, $this->marta->id]));

    expect(Planificacion::cambios(Planificacion::registro('planificacion.comunicacion.editada')))->toBe(['interesado_ids' => [[$this->rosa->id], [$this->rosa->id, $this->marta->id]]]);

    $this->servicio->eliminar($comunicacion->fresh());

    expect(Comunicacion::query()->count())->toBe(0)
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::COMUNICACIONES))->toBeFalse();
});

it('lista las comunicaciones con los nombres de la audiencia', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->rosa->id, $this->marta->id]));

    expect($this->servicio->audiencias($this->proyecto))->toBe([$this->marta->id => 'Marta Ríos', $this->rosa->id => 'Rosa Vega']);
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeComunicacion([$this->rosa->id])))->toThrow(RuntimeException::class)
        ->and(Comunicacion::query()->count())->toBe(0);
});
