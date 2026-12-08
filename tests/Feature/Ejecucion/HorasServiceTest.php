<?php

use App\Models\Enums\Fase;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\HorasService;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 3: FR-011, FR-012; data-model.md → RegistroHoras.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Ejecucion::proyecto($this->gerente);
    [$this->ana, $this->luis] = $partes['miembros'];
    $this->ana->forceFill(['costo_hora_centavos' => 3000, 'fecha_alta' => CarbonImmutable::parse('2027-02-01', 'UTC')])->save();
    $this->tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id, 'actividad_id' => $partes['actividades'][0]->id, 'titulo' => 'Entrevistas']);
    $this->horas = app(HorasService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function datosHoras(object $test, array $cambios = []): array
{
    return ['tarea_id' => $test->tarea->id, 'miembro_id' => $test->ana->id, 'fecha' => CarbonImmutable::parse('2027-03-15', 'UTC'), 'horas' => 2.5, 'descripcion' => null, ...$cambios];
}

it('registra las horas con el costo de la tarifa del miembro y completa el entregable', function () {
    $registro = $this->horas->registrar($this->proyecto, datosHoras($this));

    expect($registro->costo_centavos)->toBe(7500)
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TRABAJO))->toBeTrue()
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.horas.registradas'))['costo_centavos'])->toBe([null, 7500])
        ->and(Ejecucion::registro('ejecucion.horas.registradas')->elemento_descripcion)->toBe('Ana Ruiz, 15/03/2027 (PRY-700)');
});

it('conserva el costo aunque después cambie la tarifa y lo recalcula al editar', function () {
    $registro = $this->horas->registrar($this->proyecto, datosHoras($this));
    $this->ana->forceFill(['costo_hora_centavos' => 4000])->save();

    expect($registro->fresh()->costo_centavos)->toBe(7500);

    $this->horas->actualizar($registro->fresh(), datosHoras($this, ['horas' => 3.0]));
    expect($registro->fresh()->costo_centavos)->toBe(12000)
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.horas.editadas'))['horas'])->toBe([2.5, 3.0]);
});

it('redondea el costo al centavo', function () {
    $this->ana->forceFill(['costo_hora_centavos' => 3333])->save();

    expect($this->horas->registrar($this->proyecto, datosHoras($this, ['horas' => 0.25]))->costo_centavos)->toBe(833);
});

it('rechaza una fecha futura, un miembro fuera del equipo en esa fecha y una tarea de otro proyecto', function (string $caso, string $campo) {
    $otro = Proyecto::factory()->enFase(Fase::Ejecucion)->create();
    $cambios = match ($caso) {
        'mañana' => ['fecha' => CarbonImmutable::parse('2027-03-16', 'UTC')],
        'antes del alta' => ['fecha' => CarbonImmutable::parse('2027-01-31', 'UTC')],
        'después de la baja' => ['miembro_id' => MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id, 'fecha_alta' => CarbonImmutable::parse('2027-01-01', 'UTC'), 'fecha_baja' => CarbonImmutable::parse('2027-03-14', 'UTC')])->id],
        'miembro de otro proyecto' => ['miembro_id' => MiembroEquipo::factory()->create(['proyecto_id' => $otro->id])->id],
        default => ['tarea_id' => Tarea::factory()->create(['proyecto_id' => $otro->id])->id],
    };

    expect(Ejecucion::errores(fn () => $this->horas->registrar($this->proyecto, datosHoras($this, $cambios))))->toHaveKey($campo)
        ->and(RegistroHoras::query()->count())->toBe(0);
})->with([
    ['mañana', 'fecha'],
    ['antes del alta', 'miembro_id'],
    ['después de la baja', 'miembro_id'],
    ['miembro de otro proyecto', 'miembro_id'],
    ['tarea de otro proyecto', 'tarea_id'],
]);

it('acepta las horas del último día en el equipo', function () {
    $this->ana->forceFill(['fecha_baja' => CarbonImmutable::parse('2027-03-15', 'UTC')])->save();

    expect($this->horas->registrar($this->proyecto, datosHoras($this))->exists)->toBeTrue();
});

it('no deja pasar de 24 horas de un miembro en un día, salvo el propio registro al editarlo', function () {
    $registro = $this->horas->registrar($this->proyecto, datosHoras($this, ['horas' => 20.0]));

    expect(Ejecucion::errores(fn () => $this->horas->registrar($this->proyecto, datosHoras($this, ['horas' => 4.5]))))
        ->toBe(['horas' => ['Con este registro, Ana Ruiz superaría las 24 horas el 15/03/2027: ya tiene 20 h registradas ese día.']]);

    $this->horas->registrar($this->proyecto, datosHoras($this, ['horas' => 4.0]));
    $this->horas->actualizar($registro->fresh(), datosHoras($this, ['horas' => 19.5]));
    expect(RegistroHoras::query()->sum('horas'))->toEqual(23.5);
});

it('elimina un registro y reabre el entregable con el último', function () {
    $registro = $this->horas->registrar($this->proyecto, datosHoras($this));

    $this->horas->eliminar($registro);

    expect(RegistroHoras::query()->count())->toBe(0)
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TRABAJO))->toBeFalse()
        ->and(Ejecucion::cambios(Ejecucion::registro('ejecucion.horas.eliminadas'))['horas'])->toBe([2.5, null]);
});

it('no guarda las horas si la bitácora falla', function () {
    Ejecucion::hacerFallarLaBitacora();

    expect(fn () => $this->horas->registrar($this->proyecto, datosHoras($this)))->toThrow(RuntimeException::class)
        ->and(RegistroHoras::query()->count())->toBe(0);
});

it('lista los registros más recientes primero', function () {
    $this->horas->registrar($this->proyecto, datosHoras($this, ['fecha' => CarbonImmutable::parse('2027-03-10', 'UTC'), 'descripcion' => 'Antes']));
    $this->horas->registrar($this->proyecto, datosHoras($this, ['descripcion' => 'Después']));

    expect($this->horas->listar($this->proyecto)->pluck('descripcion')->all())->toBe(['Después', 'Antes']);
});
