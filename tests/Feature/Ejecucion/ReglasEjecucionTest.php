<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Ejecucion\ReglasEjecucion;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 007, FR-001 y FR-002; research D-01, D-07.

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    $this->reglas = app(ReglasEjecucion::class);
});

it('deja registrar el trabajo en Ejecución y en Seguimiento y control', function (Fase $fase, ?string $trabajo, ?string $entrega) {
    $proyecto = Proyecto::factory()->enFase($fase)->create();

    expect($this->reglas->impedimento($proyecto, ReglasEjecucion::TRABAJO) === null)->toBe($trabajo === null)
        ->and($this->reglas->impedimento($proyecto, ReglasEjecucion::ENTREGA) === null)->toBe($entrega === null);
})->with([
    'Inicio' => [Fase::Inicio, 'no', 'no'],
    'Planificación' => [Fase::Planificacion, 'no', 'no'],
    'Ejecución' => [Fase::Ejecucion, null, null],
    'Seguimiento y control' => [Fase::SeguimientoControl, null, null],
    'Cierre' => [Fase::Cierre, 'no', null],
]);

it('explica el motivo fuera de fase y con el proyecto cerrado', function () {
    expect($this->reglas->impedimento(Proyecto::factory()->enFase(Fase::Planificacion)->create(), ReglasEjecucion::TRABAJO))
        ->toBe('El proyecto está en la fase de Planificación: las tareas, las horas, los costos y los hitos se registran en las fases de Ejecución y de Seguimiento y control.')
        ->and($this->reglas->impedimento(Proyecto::factory()->enFase(Fase::Inicio)->create(), ReglasEjecucion::ENTREGA))
        ->toBe('El proyecto está en la fase de Inicio: los incidentes y los entregables al cliente se registran en las fases de Ejecución, Seguimiento y control y Cierre.')
        ->and($this->reglas->impedimento(Proyecto::factory()->cerrado()->create(), ReglasEjecucion::ENTREGA))
        ->toBe(ReglasEjecucion::MENSAJE_CERRADO);
});

it('permite trabajar con el proyecto en pausa', function () {
    expect($this->reglas->impedimento(Proyecto::factory()->enFase(Fase::Ejecucion)->enPausa()->create(), ReglasEjecucion::TRABAJO))->toBeNull();
});

it('rechaza un grupo desconocido', fn () => app(ReglasEjecucion::class)->impedimento(Proyecto::factory()->create(), 'otro'))->throws(InvalidArgumentException::class);

describe('cambiar', function () {
    beforeEach(function () {
        $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
    });

    it('relee el proyecto dentro de la transacción y exige el impedimento', function () {
        Proyecto::query()->whereKey($this->proyecto->id)->update(['fase' => Fase::Cierre->value]);

        expect(Ejecucion::errores(fn () => $this->reglas->cambiar($this->proyecto->id, ReglasEjecucion::TRABAJO, fn () => null)))
            ->toHaveKey(ReglasEjecucion::CAMPO);
    });

    it('deshace todo si algo falla y sincroniza los entregables al terminar', function () {
        expect(fn () => $this->reglas->cambiar($this->proyecto->id, ReglasEjecucion::TRABAJO, function (Proyecto $p) {
            Tarea::factory()->create(['proyecto_id' => $p->id]);
            throw new RuntimeException('Fallo');
        }))->toThrow(RuntimeException::class)
            ->and(Tarea::query()->count())->toBe(0);

        $resultado = $this->reglas->cambiar($this->proyecto->id, ReglasEjecucion::TRABAJO, function (Proyecto $p) {
            Tarea::factory()->create(['proyecto_id' => $p->id, 'responsable_miembro_id' => 'x']);

            return 'hecho';
        });

        expect($resultado)->toBe('hecho')->and(Ejecucion::entregableCompleto($this->proyecto, Ejecucion::TAREAS))->toBeTrue();
    });
});
