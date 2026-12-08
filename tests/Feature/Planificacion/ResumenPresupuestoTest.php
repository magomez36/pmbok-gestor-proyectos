<?php

use App\Models\ActaConstitucion;
use App\Models\Actividad;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Services\Planificacion\ResumenPresupuesto;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, FR-017; data-model.md → "Cálculos": totales del presupuesto con casos numéricos conocidos (research D-04).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->proyecto = Proyecto::factory()->create();
    $id = ['proyecto_id' => $this->proyecto->id];
    PartidaPresupuesto::factory()->create([...$id, 'categoria' => 'software', 'descripcion' => 'Licencias', 'monto_centavos' => 150_000]);
    PartidaPresupuesto::factory()->create([...$id, 'categoria' => 'personal', 'descripcion' => 'Desarrollo', 'monto_centavos' => 600_000]);
    PartidaPresupuesto::factory()->create([...$id, 'categoria' => 'personal', 'descripcion' => 'Análisis', 'monto_centavos' => 250_000]);
    PartidaPresupuesto::factory()->create([...$id, 'categoria' => 'contingencia', 'descripcion' => 'Reserva', 'monto_centavos' => 100_000, 'es_reserva' => true]);
});

it('suma el BAC sin la reserva, la reserva y el total', function () {
    $resumen = ResumenPresupuesto::de($this->proyecto);

    expect($resumen->bac)->toBe(1_000_000)
        ->and($resumen->reserva)->toBe(100_000)
        ->and($resumen->total())->toBe(1_100_000)
        ->and($resumen->partidas)->toBe(4);
});

it('agrupa por categoría en el orden del catálogo, con su nombre y subtotal', function () {
    $categorias = ResumenPresupuesto::de($this->proyecto)->categorias;

    expect(array_column($categorias, 'nombre'))->toBe(['Personal', 'Software y licencias', 'Reserva de contingencia'])
        ->and(array_column($categorias, 'subtotal'))->toBe([850_000, 150_000, 100_000])
        ->and($categorias[0]['partidas']->pluck('descripcion')->all())->toBe(['Análisis', 'Desarrollo']);
});

it('compara con el presupuesto preliminar del acta', function () {
    expect(ResumenPresupuesto::de($this->proyecto)->diferenciaPreliminar())->toBeNull();

    ActaConstitucion::factory()->create(['proyecto_id' => $this->proyecto->id, 'presupuesto_preliminar_centavos' => 1_000_000]);

    expect(ResumenPresupuesto::de($this->proyecto)->diferenciaPreliminar())->toBe(100_000);
});

it('compara el valor planificado de las actividades con el BAC', function () {
    Actividad::factory()->create(['proyecto_id' => $this->proyecto->id, 'valor_planificado_centavos' => 400_000]);
    $resumen = ResumenPresupuesto::de($this->proyecto);

    expect($resumen->valorPlanificado)->toBe(400_000)
        ->and($resumen->diferenciaValorPlanificado())->toBe(-600_000)
        ->and($resumen->coincideValorPlanificado())->toBeFalse()
        ->and($resumen->avisoValorPlanificado())->toBe('El valor planificado de las actividades ($ 4.000,00) no coincide con el BAC del presupuesto ($ 10.000,00): faltan $ 6.000,00 por repartir.');

    Actividad::factory()->create(['proyecto_id' => $this->proyecto->id, 'valor_planificado_centavos' => 700_000]);

    expect(ResumenPresupuesto::de($this->proyecto)->avisoValorPlanificado())->toBe('El valor planificado de las actividades ($ 11.000,00) no coincide con el BAC del presupuesto ($ 10.000,00): sobran $ 1.000,00.');

    Actividad::query()->where('valor_planificado_centavos', 700_000)->update(['valor_planificado_centavos' => 600_000]);

    expect(ResumenPresupuesto::de($this->proyecto)->coincideValorPlanificado())->toBeTrue()
        ->and(ResumenPresupuesto::de($this->proyecto)->avisoValorPlanificado())->toBeNull();
});
