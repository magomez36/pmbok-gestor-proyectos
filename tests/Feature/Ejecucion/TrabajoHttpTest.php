<?php

use App\Http\Controllers\Ejecucion\HorasController;
use App\Models\CostoReal;
use App\Models\Enums\Fase;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\Horas;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 3: pantalla de horas y costos reales con sus totales y el BAC (FR-014).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente);
    [$this->ana] = $partes['miembros'];
    $this->actingAs($this->gerente);
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('muestra los estados vacíos y pide crear tareas antes de registrar horas', function () {
    $this->get(route('ejecucion.trabajo.index', $this->proyecto))->assertOk()
        ->assertSee('Todavía no hay horas registradas.')
        ->assertSee('Todavía no hay otros costos reales.')
        ->assertSee('Sin línea base de costo aprobada.');

    $this->get(route('ejecucion.horas.create', $this->proyecto))
        ->assertRedirect(route('ejecucion.trabajo.index', $this->proyecto))
        ->assertSessionHasErrors(['ejecucion' => HorasController::SIN_TAREAS]);
});

it('muestra los registros con sus totales y el porcentaje del BAC aprobado', function () {
    $this->proyecto->forceFill(['fase' => Fase::Planificacion])->save();
    Auth::login($this->gerente);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    app(AprobacionPlanificacion::class)->aprobar($this->proyecto);
    $this->proyecto->forceFill(['fase' => Fase::Ejecucion])->save();

    $tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'titulo' => 'Entrevistas']);
    RegistroHoras::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id, 'miembro_id' => $this->ana->id,
        'fecha' => CarbonImmutable::parse('2027-03-12', 'UTC'), 'horas' => 2.5, 'costo_centavos' => 7_500, 'descripcion' => 'Con el cliente']);
    CostoReal::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => null, 'fecha' => CarbonImmutable::parse('2027-03-10', 'UTC'),
        'concepto' => 'Licencia anual', 'tipo' => 'licencia', 'monto_centavos' => 22_500]);

    $this->get(route('ejecucion.trabajo.index', $this->proyecto))->assertOk()
        ->assertSeeInOrder(['Horas registradas', '2,5 h', 'Costo de las horas', '75,00', 'Otros costos reales', '225,00', 'Costo real total (AC)', '300,00', '1,0 % del presupuesto (BAC)'])
        ->assertSeeInOrder(['12/03/2027', 'Ana Ruiz', 'Entrevistas', '2,5 h'])
        ->assertSeeInOrder(['10/03/2027', 'Licencia anual'])
        ->assertSee(route('ejecucion.horas.create', $this->proyecto));
});

it('abre los formularios de horas y costos, y elimina los registros', function () {
    $tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $registro = RegistroHoras::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id, 'miembro_id' => $this->ana->id, 'horas' => 1.5]);
    $costo = CostoReal::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id]);

    $this->get(route('ejecucion.horas.create', $this->proyecto))->assertOk()->assertSee('value="2027-03-15"', false);
    $this->get(route('ejecucion.horas.edit', [$this->proyecto, $registro->id]))->assertOk()->assertSee('value="'.Horas::aTexto(1.5).'"', false);
    $this->get(route('ejecucion.costos.create', $this->proyecto))->assertOk()->assertSee('Licencia');
    $this->get(route('ejecucion.costos.edit', [$this->proyecto, $costo->id]))->assertOk()->assertSee('Eliminar…');

    $this->put(route('ejecucion.horas.update', [$this->proyecto, $registro->id]), ['tarea_id' => $tarea->id, 'miembro_id' => $this->ana->id, 'fecha' => '2027-03-14', 'horas' => '3'])
        ->assertSessionHas('status', 'Horas actualizadas: 3 h de Ana Ruiz.');
    $this->put(route('ejecucion.costos.update', [$this->proyecto, $costo->id]), ['fecha' => '2027-03-14', 'concepto' => 'Otro', 'tipo' => 'servicio', 'monto' => '5,00'])
        ->assertSessionHas('status', 'Costo «Otro» actualizado.');

    $this->delete(route('ejecucion.horas.destroy', [$this->proyecto, $registro->id]))->assertSessionHas('status');
    $this->delete(route('ejecucion.costos.destroy', [$this->proyecto, $costo->id]))->assertSessionHas('status', 'Costo «Otro» eliminado.');
    expect(RegistroHoras::query()->count() + CostoReal::query()->count())->toBe(0);
});

it('devuelve al formulario el error de las 24 horas junto al campo', function () {
    $tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id]);
    RegistroHoras::factory()->create(['proyecto_id' => $this->proyecto->id, 'tarea_id' => $tarea->id, 'miembro_id' => $this->ana->id, 'fecha' => CarbonImmutable::parse('2027-03-15', 'UTC'), 'horas' => 23.0]);

    $this->from(route('ejecucion.horas.create', $this->proyecto))
        ->post(route('ejecucion.horas.store', $this->proyecto), ['tarea_id' => $tarea->id, 'miembro_id' => $this->ana->id, 'fecha' => '2027-03-15', 'horas' => '2'])
        ->assertRedirect(route('ejecucion.horas.create', $this->proyecto))
        ->assertSessionHasErrors('horas');
});

it('muestra el registro en modo lectura en Cierre', function () {
    $this->proyecto->forceFill(['fase' => Fase::Cierre])->save();

    $this->get(route('ejecucion.trabajo.index', $this->proyecto))->assertOk()
        ->assertSee('Solo lectura')
        ->assertDontSee(route('ejecucion.horas.create', $this->proyecto));
});
