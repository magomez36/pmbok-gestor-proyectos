<?php

use App\Models\Actividad;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\Riesgo;
use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Planificacion\AprobacionPlanificacion;
use App\Services\Planificacion\EntregablesPlanificacion;
use App\Services\Planificacion\ReglasPlanificacion;
use App\Services\Planificacion\ResumenPresupuesto;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 9: aprobación y versión 1 de las líneas base (FR-025 a FR-027; data-model.md → lineas_base; research D-09, D-21).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-611']);
    Auth::login($this->gerente);
    $this->partes = Planificacion::completa($this->proyecto);
    app(EntregablesPlanificacion::class)->sincronizar($this->proyecto);
    $this->aprobacion = app(AprobacionPlanificacion::class);
});

function linea(TipoLineaBase $tipo): LineaBase
{
    return LineaBase::query()->where('tipo', $tipo->value)->firstOrFail();
}

it('crea las tres líneas base en su versión 1, vigentes, con quién y cuándo', function () {
    $this->aprobacion->aprobar($this->proyecto);

    foreach (TipoLineaBase::cases() as $tipo) {
        $linea = linea($tipo);
        expect($linea->version)->toBe(1)
            ->and($linea->vigente)->toBeTrue()
            ->and($linea->solicitud_cambio_id)->toBeNull()
            ->and($linea->motivo)->toBeNull()
            ->and($linea->aprobada_por)->toBe(['id' => (string) $this->gerente->getKey(), 'nombre' => 'Ana Torres'])
            ->and($linea->aprobada_en)->not->toBeNull();
    }

    expect(LineaBase::query()->count())->toBe(3);
});

it('copia el alcance, el cronograma y el costo con la forma del contrato', function () {
    $this->aprobacion->aprobar($this->proyecto);
    [$analisis, $desarrollo, $hito] = $this->partes['actividades'];

    expect(linea(TipoLineaBase::Alcance)->contenido)->toBe(['elementos' => [
        ['id' => $this->partes['raiz']->id, 'codigo' => '1', 'nombre' => 'Portal', 'tipo' => 'entregable'],
        ['id' => $this->partes['paquete']->id, 'codigo' => '1.1', 'nombre' => 'Formularios', 'tipo' => 'paquete_trabajo'],
    ]])
        ->and(linea(TipoLineaBase::Cronograma)->contenido['actividades'])->toBe([
            ['id' => $analisis->id, 'nombre' => 'Análisis', 'inicio' => '2027-03-01', 'fin' => '2027-03-10', 'es_hito' => false, 'valor_planificado_centavos' => 1_000_000],
            ['id' => $desarrollo->id, 'nombre' => 'Desarrollo', 'inicio' => '2027-03-11', 'fin' => '2027-04-09', 'es_hito' => false, 'valor_planificado_centavos' => 2_000_000],
            ['id' => $hito->id, 'nombre' => 'Hito: portal listo', 'inicio' => '2027-04-09', 'fin' => '2027-04-09', 'es_hito' => true, 'valor_planificado_centavos' => 0],
        ])
        ->and(linea(TipoLineaBase::Costo)->contenido['total_centavos'])->toBe(ResumenPresupuesto::de($this->proyecto)->bac)
        ->and(linea(TipoLineaBase::Costo)->contenido['total_centavos'])->toBe(3_000_000)
        ->and(collect(linea(TipoLineaBase::Costo)->contenido['partidas'])->pluck('es_reserva')->all())->toBe([false, false, true]);
});

it('aprueba el plan, completa el entregable y lo registra todo en la bitácora', function () {
    $this->aprobacion->aprobar($this->proyecto);
    $plan = PlanProyecto::query()->first();
    $registro = Planificacion::registro('planificacion.lineas_base.aprobadas');

    expect($plan->aprobado_en)->not->toBeNull()
        ->and($plan->aprobado_por['nombre'])->toBe('Ana Torres')
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::LINEAS_BASE))->toBeTrue()
        ->and($registro->elemento_descripcion)->toBe('Plan de PRY-611')
        ->and($registro->datos['bac_centavos'])->toBe(3_000_000)
        ->and($registro->datos['elementos'])->toBe(2)
        ->and($registro->datos['actividades'])->toBe(3)
        ->and($registro->datos['lineas_base'])->toHaveCount(3);
});

it('las líneas base no cambian si después cambian los datos vivos', function () {
    $this->aprobacion->aprobar($this->proyecto);
    Actividad::query()->whereKey($this->partes['actividades'][0]->id)->update(['nombre' => 'Otro nombre', 'fin_planificado' => CarbonImmutable::parse('2027-05-01', 'UTC')]);

    expect(linea(TipoLineaBase::Cronograma)->fresh()->contenido['actividades'][0])->toMatchArray(['nombre' => 'Análisis', 'fin' => '2027-03-10']);
});

it('rechaza la aprobación si falta algo, sin crear nada', function () {
    Riesgo::query()->delete();

    expect(Planificacion::errores(fn () => $this->aprobacion->aprobar($this->proyecto)))
        ->toBe(['aprobacion' => ['Falta: Registro de riesgos con respuesta y responsable (Todavía no hay riesgos registrados.).']])
        ->and(LineaBase::query()->count())->toBe(0)
        ->and(PlanProyecto::query()->first()->aprobado_en)->toBeNull();
});

it('no aprueba dos veces: la segunda recibe el aviso y no hay otra versión 1', function () {
    $this->aprobacion->aprobar($this->proyecto);

    expect(Planificacion::errores(fn () => $this->aprobacion->aprobar($this->proyecto)))
        ->toBe(['planificacion' => [ReglasPlanificacion::MENSAJE_APROBADA]])
        ->and(LineaBase::query()->count())->toBe(3);
});

it('si otra petición aprobó entre la comprobación y el cambio, avisa y no crea líneas base', function () {
    $aprobacion = new class(app(Auditoria::class), app(ReglasPlanificacion::class), app(EntregablesPlanificacion::class), app(EntregablesDeFase::class)) extends AprobacionPlanificacion
    {
        protected function antesDeMarcar(PlanProyecto $plan): void
        {
            PlanProyecto::query()->whereKey($plan->id)->update(['aprobado_en' => now()]);
        }
    };

    expect(Planificacion::errores(fn () => $aprobacion->aprobar($this->proyecto)))
        ->toBe(['aprobacion' => [AprobacionPlanificacion::MENSAJE_YA_APROBADA]])
        ->and(LineaBase::query()->count())->toBe(0);
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->aprobacion->aprobar($this->proyecto))->toThrow(RuntimeException::class)
        ->and(LineaBase::query()->count())->toBe(0)
        ->and(PlanProyecto::query()->first()->aprobado_en)->toBeNull()
        ->and(RegistroAuditoria::query()->where('accion', 'planificacion.lineas_base.aprobadas')->count())->toBe(0);
});
