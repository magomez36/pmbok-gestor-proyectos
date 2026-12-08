<?php

use App\Models\CostoReal;
use App\Models\Enums\Fase;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\CostosService;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 3: FR-013; data-model.md → CostoReal.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto] = Ejecucion::proyecto($this->gerente);
    $this->partida = PartidaPresupuesto::query()->where('proyecto_id', $this->proyecto->id)->where('descripcion', 'Licencias')->sole();
    $this->tarea = Tarea::factory()->create(['proyecto_id' => $this->proyecto->id]);
    $this->costos = app(CostosService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function datosCosto(array $cambios = []): array
{
    return ['fecha' => CarbonImmutable::parse('2027-03-12', 'UTC'), 'concepto' => 'Licencia de la herramienta de pruebas', 'tipo' => 'licencia',
        'monto_centavos' => 150_000, 'tarea_id' => null, 'partida_id' => null, ...$cambios];
}

it('registra, edita y elimina un costo real con su bitácora', function () {
    $costo = $this->costos->registrar($this->proyecto, datosCosto(['tarea_id' => $this->tarea->id, 'partida_id' => $this->partida->id]));

    expect($costo->monto_centavos)->toBe(150_000)
        ->and(Ejecucion::registro('ejecucion.costo.registrado')->elemento_descripcion)->toBe('Licencia de la herramienta de pruebas (PRY-700)');

    $this->costos->actualizar($costo, datosCosto(['monto_centavos' => 160_000]));
    expect(Ejecucion::cambios(Ejecucion::registro('ejecucion.costo.editado'))['monto_centavos'])->toBe([150_000, 160_000])
        ->and($costo->fresh()->tarea_id)->toBeNull();

    $this->costos->eliminar($costo->fresh());
    expect(CostoReal::query()->count())->toBe(0)
        ->and(Ejecucion::registro('ejecucion.costo.eliminado'))->not->toBeNull();
});

it('rechaza tipos fuera del catálogo, fechas futuras y referencias de otro proyecto', function (string $caso, string $campo) {
    $otro = Proyecto::factory()->enFase(Fase::Ejecucion)->create();
    $cambios = match ($caso) {
        'tipo' => ['tipo' => 'sobornos'],
        'fecha' => ['fecha' => CarbonImmutable::parse('2027-03-16', 'UTC')],
        'tarea' => ['tarea_id' => Tarea::factory()->create(['proyecto_id' => $otro->id])->id],
        default => ['partida_id' => PartidaPresupuesto::factory()->create(['proyecto_id' => $otro->id])->id],
    };

    expect(Ejecucion::errores(fn () => $this->costos->registrar($this->proyecto, datosCosto($cambios))))->toHaveKey($campo)
        ->and(CostoReal::query()->count())->toBe(0);
})->with([['tipo', 'tipo'], ['fecha', 'fecha'], ['tarea', 'tarea_id'], ['partida', 'partida_id']]);

it('lista los costos más recientes primero', function () {
    $this->costos->registrar($this->proyecto, datosCosto(['concepto' => 'Antes', 'fecha' => CarbonImmutable::parse('2027-03-01', 'UTC')]));
    $this->costos->registrar($this->proyecto, datosCosto(['concepto' => 'Después']));

    expect($this->costos->listar($this->proyecto)->pluck('concepto')->all())->toBe(['Después', 'Antes']);
});
