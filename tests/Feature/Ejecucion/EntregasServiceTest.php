<?php

use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\User;
use App\Services\Ejecucion\EntregasService;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, historia 5: FR-018 a FR-020; data-model.md → EntregableProducto; research D-04, D-09.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    Ejecucion::fijarHora();
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Ejecucion::proyecto($this->gerente);
    $this->entregas = app(EntregasService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function crearEntregable(object $test, array $cambios = []): EntregableProducto
{
    return $test->entregas->crear($test->proyecto, ['nombre' => 'Módulo de registro', 'descripcion' => null, 'elemento_alcance_id' => null, ...$cambios]);
}

it('crea un entregable en trabajo y reabre el entregable de fase', function () {
    $entregable = crearEntregable($this, ['elemento_alcance_id' => $this->partes['paquete']->id]);

    expect($entregable->estado)->toBe(EstadoEntregableProducto::EnTrabajo)
        ->and($entregable->presentaciones)->toBe([])
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::ENTREGAS))->toBeFalse()
        ->and(Ejecucion::registro('ejecucion.entregable.creado')->elemento_descripcion)->toBe('Módulo de registro (PRY-700)');
});

it('rechaza un elemento del alcance de otro proyecto', function () {
    expect(Ejecucion::errores(fn () => crearEntregable($this, ['elemento_alcance_id' => ElementoAlcance::factory()->create()->id])))
        ->toHaveKey('elemento_alcance_id');
});

it('presenta, rechaza con motivo, vuelve a presentar y acepta, con el historial', function () {
    $entregable = crearEntregable($this);

    $this->entregas->presentar($entregable);
    expect($entregable->fresh()->estado)->toBe(EstadoEntregableProducto::Presentado)
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::ENTREGAS))->toBeTrue();

    Ejecucion::fijarHora('2027-03-18 14:00:00');
    $this->entregas->decidir($entregable->fresh(), false, 'Rosa Vega', 'Faltan las validaciones del correo.');
    $rechazado = $entregable->fresh();
    expect($rechazado->estado)->toBe(EstadoEntregableProducto::Rechazado)
        ->and($rechazado->presentaciones[0])->toBe([
            'presentado_en' => '2027-03-16T03:00:00Z', 'resultado' => 'rechazado', 'decidido_en' => '2027-03-18T14:00:00Z',
            'decidido_por' => 'Rosa Vega', 'motivo' => 'Faltan las validaciones del correo.',
        ])
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::ENTREGAS))->toBeFalse()
        ->and(Ejecucion::registro('ejecucion.entregable.rechazado')->datos['motivo'])->toBe('Faltan las validaciones del correo.');

    $this->entregas->actualizar($rechazado, ['nombre' => 'Módulo de registro v2', 'descripcion' => 'Con validaciones', 'elemento_alcance_id' => null]);
    $this->entregas->presentar($rechazado->fresh());
    $this->entregas->decidir($entregable->fresh(), true, 'Rosa Vega', null);

    $aceptado = $entregable->fresh();
    expect($aceptado->estado)->toBe(EstadoEntregableProducto::Aceptado)
        ->and($aceptado->aceptado_en->toIso8601ZuluString())->toBe('2027-03-18T14:00:00Z')
        ->and($aceptado->presentaciones)->toHaveCount(2)
        ->and($aceptado->presentaciones[1]['resultado'])->toBe('aceptado')
        ->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::ENTREGAS))->toBeTrue();
});

it('exige el motivo del rechazo', function () {
    $entregable = crearEntregable($this);
    $this->entregas->presentar($entregable);

    expect(Ejecucion::errores(fn () => $this->entregas->decidir($entregable->fresh(), false, 'Rosa Vega', ' ')))
        ->toBe(['motivo' => [EntregasService::MENSAJE_MOTIVO]]);
});

it('cuenta solo la primera de dos decisiones simultáneas', function () {
    $entregable = crearEntregable($this);
    $this->entregas->presentar($entregable);
    $pestana1 = $entregable->fresh();
    $pestana2 = $entregable->fresh();

    $this->entregas->decidir($pestana1, true, 'Rosa Vega', null);

    expect(Ejecucion::errores(fn () => $this->entregas->decidir($pestana2, false, 'Otro', 'No')))
        ->toBe(['entregable' => [EntregasService::MENSAJE_YA_DECIDIDO]])
        ->and($entregable->fresh()->estado)->toBe(EstadoEntregableProducto::Aceptado);
});

it('no decide un entregable que no está presentado ni presenta uno aceptado o presentado', function () {
    $entregable = crearEntregable($this);

    expect(Ejecucion::errores(fn () => $this->entregas->decidir($entregable, true, 'Rosa', null)))->toHaveKey('entregable');

    $this->entregas->presentar($entregable);
    expect(Ejecucion::errores(fn () => $this->entregas->presentar($entregable->fresh())))->toHaveKey('entregable');
});

it('solo edita y elimina lo que está en trabajo o rechazado, y nunca lo ya presentado al eliminar', function () {
    $nuevo = crearEntregable($this);
    $presentado = crearEntregable($this, ['nombre' => 'Manual']);
    $this->entregas->presentar($presentado);

    expect(Ejecucion::errores(fn () => $this->entregas->actualizar($presentado->fresh(), ['nombre' => 'X', 'descripcion' => null, 'elemento_alcance_id' => null])))->toHaveKey('entregable')
        ->and($this->entregas->impedimentoParaEliminar($presentado->fresh()))->toBe(EntregasService::MENSAJE_PRESENTADO)
        ->and(Ejecucion::errores(fn () => $this->entregas->eliminar($presentado->fresh())))->toHaveKey('entregable')
        ->and($this->entregas->impedimentoParaEliminar($nuevo))->toBeNull();

    $this->entregas->eliminar($nuevo);
    expect(EntregableProducto::query()->count())->toBe(1)
        ->and(Ejecucion::registro('ejecucion.entregable.eliminado'))->not->toBeNull();
});

it('relee el entregable antes de cambiarlo: dos pestañas no lo presentan dos veces ni editan uno ya presentado', function () {
    $entregable = crearEntregable($this);
    $otraPestana = EntregableProducto::query()->findOrFail($entregable->id);

    $this->entregas->presentar($entregable);

    expect(Ejecucion::errores(fn () => $this->entregas->presentar($otraPestana)))->toBe(['entregable' => [EntregasService::MENSAJE_NO_PRESENTABLE]])
        ->and(Ejecucion::errores(fn () => $this->entregas->actualizar($otraPestana, ['nombre' => 'Otro', 'descripcion' => null, 'elemento_alcance_id' => null])))->toHaveKey('entregable')
        ->and(Ejecucion::errores(fn () => $this->entregas->eliminar($otraPestana)))->toHaveKey('entregable')
        ->and($entregable->fresh()->presentaciones)->toHaveCount(1)
        ->and($entregable->fresh()->nombre)->toBe('Módulo de registro')
        ->and(Ejecucion::cuenta('ejecucion.entregable.presentado'))->toBe(1);
});
