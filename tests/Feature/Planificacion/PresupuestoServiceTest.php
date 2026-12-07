<?php

use App\Models\Actividad;
use App\Models\Catalogo;
use App\Models\Enums\Fase;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Planificacion\PresupuestoService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 4: presupuesto por partidas (FR-016; data-model.md → partidas_presupuesto).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-606']);
    Auth::login($this->gerente);
    $this->servicio = app(PresupuestoService::class);
});

it('crea una partida, completa el entregable y la deja en la bitácora', function () {
    $partida = $this->servicio->crear($this->proyecto, Planificacion::datosDePartida());

    expect($partida->monto_centavos)->toBe(2_500_000)
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::PRESUPUESTO))->toBeTrue()
        ->and(Planificacion::registro('planificacion.partida.creada')->elemento_descripcion)->toBe('Equipo de desarrollo (PRY-606)');
});

it('no completa el entregable con solo la reserva', function () {
    $this->servicio->crear($this->proyecto, Planificacion::datosDePartida(['categoria' => 'contingencia', 'es_reserva' => true]));

    expect(Planificacion::entregableCompleto($this->proyecto, Planificacion::PRESUPUESTO))->toBeFalse();
});

it('rechaza categorías fuera del catálogo o inactivas y actividades ajenas o hitos', function (Closure $datos, string $campo, string $mensaje) {
    expect(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDePartida($datos($this->proyecto)))))
        ->toBe([$campo => [$mensaje]]);
})->with([
    'categoría desconocida' => [fn () => ['categoria' => 'viajes'], 'categoria', 'Elige una categoría del catálogo de categorías de presupuesto.'],
    'categoría inactiva' => [function () {
        $catalogo = Catalogo::query()->where('tipo', Catalogo::CATEGORIAS_PRESUPUESTO)->first();
        $catalogo->update(['valores' => array_map(fn ($v) => $v['clave'] === 'otros' ? [...$v, 'activo' => false] : $v, $catalogo->valores)]);

        return ['categoria' => 'otros'];
    }, 'categoria', 'Elige una categoría del catálogo de categorías de presupuesto.'],
    'actividad de otro proyecto' => [fn () => ['actividad_id' => Actividad::factory()->create()->id], 'actividad_id', 'Elige una actividad del cronograma de este proyecto que no sea un hito.'],
    'hito' => [fn (Proyecto $p) => ['actividad_id' => Actividad::factory()->hito()->create(['proyecto_id' => $p->id])->id], 'actividad_id', 'Elige una actividad del cronograma de este proyecto que no sea un hito.'],
]);

it('edita y elimina con anterior y nuevo en la bitácora y reabre el entregable', function () {
    $partida = $this->servicio->crear($this->proyecto, Planificacion::datosDePartida());
    $this->servicio->actualizar($partida, Planificacion::datosDePartida(['monto_centavos' => 3_000_000]));

    expect(Planificacion::cambios(Planificacion::registro('planificacion.partida.editada')))->toBe(['monto_centavos' => [2_500_000, 3_000_000]]);

    $this->servicio->eliminar($partida->fresh());

    expect(PartidaPresupuesto::query()->count())->toBe(0)
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::PRESUPUESTO))->toBeFalse()
        ->and(Planificacion::registro('planificacion.partida.eliminada'))->not->toBeNull();
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDePartida()))->toThrow(RuntimeException::class)
        ->and(PartidaPresupuesto::query()->count())->toBe(0);
});
