<?php

use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\Comunicacion;
use App\Models\Enums\Fase;
use App\Models\Incidente;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Riesgo;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Planificacion\EquipoService;
use App\Services\Planificacion\ReglasPlanificacion;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 1: equipo del proyecto (FR-005, FR-006; data-model.md → miembros_equipo; research D-19).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-602']);
    Auth::login($this->gerente);
    $this->servicio = app(EquipoService::class);
});

it('registra un miembro sin capacitaciones y lo deja en la bitácora', function () {
    $miembro = $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro());
    $registro = Planificacion::registro('planificacion.miembro.creado');

    expect($miembro->proyecto_id)->toBe($this->proyecto->id)
        ->and($miembro->costo_hora_centavos)->toBe(2550)
        ->and($miembro->fecha_alta->toDateString())->toBe('2027-03-01')
        ->and($miembro->capacitaciones)->toBe([])
        ->and($registro->elemento_descripcion)->toBe('Ana Ruiz (PRY-602)')
        ->and(Planificacion::cambios($registro))->toHaveKeys(['nombre', 'rol', 'dedicacion_porcentaje', 'costo_hora_centavos', 'fecha_alta']);
});

it('edita un miembro con el valor anterior y el nuevo', function () {
    $miembro = $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro());
    $this->servicio->actualizar($miembro, Planificacion::datosDeMiembro(['dedicacion_porcentaje' => 100, 'fecha_baja' => CarbonImmutable::parse('2027-06-30', 'UTC')]));

    expect(Planificacion::cambios(Planificacion::registro('planificacion.miembro.editado')))->toBe([
        'dedicacion_porcentaje' => [50, 100],
        'fecha_baja' => [null, '2027-06-30T00:00:00Z'],
    ]);
});

it('no escribe en la bitácora una edición sin cambios', function () {
    $miembro = $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro());
    $this->servicio->actualizar($miembro, Planificacion::datosDeMiembro());

    expect(Planificacion::cuenta('planificacion.miembro.editado'))->toBe(0);
});

it('elimina un miembro sin referencias y guarda sus datos en la bitácora', function () {
    $miembro = $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro());
    $this->servicio->eliminar($miembro);

    expect(MiembroEquipo::query()->count())->toBe(0)
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.miembro.eliminado'))['nombre'])->toBe(['Ana Ruiz', null]);
});

it('no elimina un miembro con referencias y dice cuáles', function (Closure $referencia, string $texto) {
    $miembro = $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro());
    $referencia($miembro);

    $motivo = $this->servicio->impedimentoParaEliminar($miembro);

    expect($motivo)->toBe("No se puede eliminar: {$texto}. Registra su fecha de baja en su lugar.")
        ->and(Planificacion::errores(fn () => $this->servicio->eliminar($miembro)))->toBe(['miembro' => [$motivo]])
        ->and(MiembroEquipo::query()->count())->toBe(1);
})->with([
    'actividad' => [fn (MiembroEquipo $m) => Actividad::factory()->create(['proyecto_id' => $m->proyecto_id, 'responsable_miembro_id' => $m->id]), 'es responsable de 1 actividad'],
    'riesgos' => [fn (MiembroEquipo $m) => Riesgo::factory()->count(2)->create(['proyecto_id' => $m->proyecto_id, 'responsable_miembro_id' => $m->id]), 'es responsable de 2 riesgos'],
    'comunicación' => [fn (MiembroEquipo $m) => Comunicacion::factory()->create(['proyecto_id' => $m->proyecto_id, 'responsable_miembro_id' => $m->id]), 'es responsable de 1 comunicación'],
    'RACI' => [fn (MiembroEquipo $m) => AsignacionRaci::factory()->create(['proyecto_id' => $m->proyecto_id, 'miembro_id' => $m->id]), 'tiene 1 asignación RACI'],
    'tarea' => [fn (MiembroEquipo $m) => Tarea::factory()->create(['proyecto_id' => $m->proyecto_id, 'responsable_miembro_id' => $m->id]), 'es responsable de 1 tarea'],
    'horas' => [fn (MiembroEquipo $m) => RegistroHoras::factory()->create(['proyecto_id' => $m->proyecto_id, 'miembro_id' => $m->id]), 'tiene 1 registro de horas'],
    'incidente' => [fn (MiembroEquipo $m) => Incidente::factory()->create(['proyecto_id' => $m->proyecto_id, 'responsable_miembro_id' => $m->id]), 'es responsable de 1 incidente'],
]);

it('lista el equipo por nombre y solo el del proyecto', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro(['nombre' => 'Zoe']));
    $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro(['nombre' => 'Bruno']));
    MiembroEquipo::factory()->create(['nombre' => 'Ajeno']);

    expect($this->servicio->listar($this->proyecto)->pluck('nombre')->all())->toBe(['Bruno', 'Zoe']);
});

it('deja cambiar el equipo en cualquier fase salvo con el proyecto cerrado', function () {
    $ejecucion = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
    $cerrado = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create();

    expect($this->servicio->crear($ejecucion, Planificacion::datosDeMiembro())->exists)->toBeTrue()
        ->and(Planificacion::errores(fn () => $this->servicio->crear($cerrado, Planificacion::datosDeMiembro())))
        ->toBe(['planificacion' => [ReglasPlanificacion::MENSAJE_CERRADO]]);
});

it('no guarda el miembro si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeMiembro()))->toThrow(RuntimeException::class)
        ->and(MiembroEquipo::query()->count())->toBe(0);
});
