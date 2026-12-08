<?php

use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\PartidaPresupuesto;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\User;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Planificacion\ReglasPlanificacion;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, FR-025; data-model.md → "Comprobaciones de la aprobación".

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    Auth::login($this->gerente);
    $this->partes = Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    $this->aprobacion = app(AprobacionPlanificacion::class);
});

function fallidas(Proyecto $proyecto): array
{
    return collect(app(AprobacionPlanificacion::class)->comprobaciones($proyecto))->reject(fn ($c) => $c['cumple'])->pluck('motivo')->values()->all();
}

it('da por buenas las seis comprobaciones con una planificación completa', function () {
    $comprobaciones = $this->aprobacion->comprobaciones($this->proyecto);

    expect($comprobaciones)->toHaveCount(6)
        ->and(collect($comprobaciones)->every(fn ($c) => $c['cumple'] && $c['motivo'] === null))->toBeTrue()
        ->and($this->aprobacion->puedeAprobar($this->proyecto))->toBeTrue();
});

it('explica qué entregables previos faltan', function () {
    Riesgo::query()->delete();
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);

    expect(fallidas($this->proyecto))->toBe(['Falta: Registro de riesgos con respuesta y responsable (Todavía no hay riesgos registrados.).']);
});

it('exige que los elementos encajen con el enfoque', function () {
    ElementoAlcance::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'E9', 'nombre' => 'Épica suelta', 'tipo' => TipoElementoAlcance::Epica]);

    expect(fallidas($this->proyecto))->toContain('No encajan con el enfoque predictivo: E9 Épica suelta.');
});

it('exige el elemento del alcance en cada actividad que no es un hito', function () {
    Actividad::query()->whereKey($this->partes['actividades'][0]->id)->update(['elemento_alcance_id' => null]);

    expect(fallidas($this->proyecto))->toBe(['Sin elemento del alcance: Análisis.']);
});

it('exige que se respeten las dependencias', function () {
    Actividad::query()->whereKey($this->partes['actividades'][0]->id)->update(['fin_planificado' => CarbonImmutable::parse('2027-03-12', 'UTC')]);

    expect(fallidas($this->proyecto))->toBe(['«Desarrollo» depende de «Análisis» (fin a inicio) y no puede empezar antes del 12/03/2027.']);
});

it('exige que el valor planificado sea igual al BAC', function () {
    PartidaPresupuesto::factory()->create(['proyecto_id' => $this->proyecto->id, 'monto_centavos' => 50_000]);

    expect(fallidas($this->proyecto))->toBe(['El valor planificado de las actividades ($ 30.000,00) no coincide con el BAC del presupuesto ($ 30.500,00): faltan $ 500,00 por repartir.']);
});

it('exige estar en Planificación y sin aprobar', function () {
    PlanProyecto::query()->update(['aprobado_en' => now()]);

    expect(fallidas($this->proyecto)[0])->toBe(ReglasPlanificacion::MENSAJE_APROBADA)
        ->and($this->aprobacion->puedeAprobar($this->proyecto))->toBeFalse();
});
