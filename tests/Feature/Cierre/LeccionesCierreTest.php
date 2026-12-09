<?php

use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Cierre\EntregablesCierre;
use App\Services\Cierre\LeccionesCierre;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 3; FR-009, FR-010.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto] = Cierre::proyecto($this->gerente);
    $this->servicio = app(LeccionesCierre::class);
});

it('agrupa las lecciones por fase en el orden del ciclo de vida', function () {
    Cierre::leccion($this->proyecto, ['fase' => Fase::Cierre, 'titulo' => 'Cerrar antes los contratos']);
    Cierre::leccion($this->proyecto, ['fase' => Fase::Ejecucion, 'titulo' => 'Demostraciones quincenales']);
    Cierre::leccion($this->proyecto, ['fase' => Fase::SeguimientoControl, 'titulo' => 'Medir cada semana']);
    Cierre::leccion(Proyecto::factory()->create(), ['titulo' => 'De otro proyecto']);

    $grupos = $this->servicio->porFase($this->proyecto);

    expect(array_map(fn (array $g) => $g['fase'], $grupos))->toBe([Fase::Ejecucion, Fase::SeguimientoControl, Fase::Cierre])
        ->and($grupos[2]['lecciones']->pluck('titulo')->all())->toBe(['Cerrar antes los contratos']);
});

it('consolida todas las lecciones del proyecto y completa el entregable', function () {
    $una = Cierre::leccion($this->proyecto);
    $otra = Cierre::leccion($this->proyecto, ['fase' => Fase::Cierre]);
    Cierre::leccion($this->proyecto, ['consolidada' => true]);
    $ajena = Cierre::leccion(Proyecto::factory()->create());

    $this->servicio->consolidar($this->proyecto);

    $registro = Ejecucion::registro('cierre.lecciones.consolidadas');
    $entregable = EntregableProyecto::query()->where('clave', Cierre::LECCIONES)->sole();

    expect(LeccionAprendida::query()->where('proyecto_id', $this->proyecto->id)->where('consolidada', false)->count())->toBe(0)
        ->and($ajena->refresh()->consolidada)->toBeFalse()
        ->and(Ejecucion::cambios($registro))->toBe(['consolidadas' => [1, 3]])
        ->and($registro->datos['lecciones'])->toEqualCanonicalizing([$una->id, $otra->id])
        ->and($entregable->completado)->toBeTrue()
        ->and($entregable->referencia['descripcion'])->toBe('3 lecciones consolidadas.');
});

it('no consolida sin ninguna lección', function () {
    expect(Ejecucion::errores(fn () => $this->servicio->consolidar($this->proyecto)))
        ->toBe(['cierre' => [LeccionesCierre::MENSAJE_SIN_LECCIONES]])
        ->and(Ejecucion::entregableCompleto($this->proyecto, Cierre::LECCIONES))->toBeFalse();
});

it('reabre el entregable en la siguiente comprobación si se registra una lección nueva', function () {
    Cierre::leccion($this->proyecto);
    $this->servicio->consolidar($this->proyecto);
    Cierre::leccion($this->proyecto, ['fase' => Fase::Cierre]);

    app(EntregablesCierre::class)->sincronizar($this->proyecto);

    expect(EntregableProyecto::query()->where('clave', Cierre::LECCIONES)->sole()->motivo_reapertura)->toBe('Hay 1 lección sin consolidar.');
});

it('no deja nada si la bitácora no puede escribirse', function () {
    Cierre::leccion($this->proyecto);
    Ejecucion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->consolidar($this->proyecto))->toThrow(RuntimeException::class);

    expect(LeccionAprendida::query()->where('consolidada', true)->count())->toBe(0)
        ->and(RegistroAuditoria::query()->count())->toBe(0);
});
