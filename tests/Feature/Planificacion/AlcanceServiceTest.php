<?php

use App\Models\Actividad;
use App\Models\AsignacionRaci;
use App\Models\ElementoAlcance;
use App\Models\EntregableProducto;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoElementoAlcance as T;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\User;
use App\Services\Planificacion\AlcanceService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 2: alcance desglosado (FR-007 a FR-010; data-model.md → elementos_alcance; research D-12, D-19).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-604']);
    PlanProyecto::factory()->enfoque(EnfoqueDesarrollo::Predictivo)->create(['proyecto_id' => $this->proyecto->id]);
    Auth::login($this->gerente);
    $this->servicio = app(AlcanceService::class);
});

it('crea un elemento de primer nivel, completa el entregable del alcance y lo deja en la bitácora', function () {
    $elemento = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['criterios_aceptacion' => ['Funciona en móvil.']]));
    $registro = Planificacion::registro('planificacion.elemento.creado');

    expect($elemento->nivel)->toBe(1)
        ->and($elemento->padre_id)->toBeNull()
        ->and($elemento->criterios_aceptacion)->toBe(['Funciona en móvil.'])
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::ALCANCE))->toBeTrue()
        ->and($registro->elemento_descripcion)->toBe('1 Portal (PRY-604)')
        ->and(Planificacion::cambios($registro))->toHaveKeys(['tipo', 'codigo', 'nombre', 'nivel', 'orden']);
});

it('calcula el nivel a partir del padre', function () {
    $raiz = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento());
    $hijo = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['codigo' => '1.1', 'tipo' => T::PaqueteTrabajo, 'padre_id' => $raiz->id]));

    expect($hijo->nivel)->toBe(2)->and($hijo->padre_id)->toBe($raiz->id);
});

it('valida contra los datos del proyecto', function (Closure $datos, string $campo, string $mensaje) {
    $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento());
    $paquete = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['codigo' => '1.1', 'tipo' => T::PaqueteTrabajo, 'padre_id' => ElementoAlcance::query()->first()->id]));

    expect(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento($datos($paquete)))))
        ->toBe([$campo => [$mensaje]]);
})->with([
    'código repetido' => [fn () => [], 'codigo', 'Ya hay un elemento con el código «1» en el proyecto.'],
    'tipo del ágil en un proyecto predictivo' => [fn () => ['codigo' => 'E1', 'tipo' => T::Epica], 'tipo', 'El enfoque predictivo no admite elementos de tipo Épica: elige Entregable o Paquete de trabajo.'],
    'padre que no admite hijos' => [fn ($paquete) => ['codigo' => '1.1.1', 'padre_id' => $paquete->id], 'padre_id', '«1.1 Portal» es un paquete de trabajo y no admite elementos dentro: elige otro padre.'],
    'padre de otro proyecto' => [fn () => ['codigo' => '9', 'padre_id' => ElementoAlcance::factory()->create()->id], 'padre_id', 'Elige un elemento del alcance de este proyecto.'],
]);

it('guarda los puntos solo en las historias', function () {
    PlanProyecto::query()->update(['enfoque' => 'hibrido']);
    $entregable = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['estimacion_puntos' => 8]));
    $historia = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['codigo' => 'HU-01', 'tipo' => T::Historia, 'padre_id' => $entregable->id, 'estimacion_puntos' => 5]));

    expect($entregable->estimacion_puntos)->toBeNull()->and($historia->estimacion_puntos)->toBe(5);
});

it('al mover un elemento recalcula el nivel de sus descendientes y no admite ciclos', function () {
    $uno = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento());
    $dos = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['codigo' => '2', 'nombre' => 'App']));
    $hijo = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['codigo' => '2.1', 'tipo' => T::PaqueteTrabajo, 'padre_id' => $dos->id]));

    $this->servicio->actualizar($dos, Planificacion::datosDeElemento(['codigo' => '1.2', 'nombre' => 'App', 'padre_id' => $uno->id]));

    expect($dos->fresh()->nivel)->toBe(2)
        ->and($hijo->fresh()->nivel)->toBe(3)
        ->and(Planificacion::errores(fn () => $this->servicio->actualizar($uno->fresh(), Planificacion::datosDeElemento(['padre_id' => $dos->id]))))
        ->toBe(['padre_id' => ['Un elemento no puede ir dentro de sí mismo ni de uno de sus elementos: elige otro padre.']]);
});

it('no mueve dentro de otro un elemento de primer nivel con roles RACI', function () {
    $uno = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento());
    $dos = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento(['codigo' => '2']));
    AsignacionRaci::factory()->create(['proyecto_id' => $this->proyecto->id, 'elemento_alcance_id' => $dos->id]);

    expect(Planificacion::errores(fn () => $this->servicio->actualizar($dos, Planificacion::datosDeElemento(['codigo' => '2', 'padre_id' => $uno->id]))))
        ->toBe(['padre_id' => ['Tiene roles en la matriz RACI, que solo es de los elementos de primer nivel: quítalos antes de moverlo dentro de otro elemento.']]);
});

it('edita con el valor anterior y el nuevo, sin escribir si no cambia nada', function () {
    $elemento = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento());
    $this->servicio->actualizar($elemento, Planificacion::datosDeElemento());
    $this->servicio->actualizar($elemento, Planificacion::datosDeElemento(['nombre' => 'Portal web']));

    expect(Planificacion::cuenta('planificacion.elemento.editado'))->toBe(1)
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.elemento.editado')))->toBe(['nombre' => ['Portal', 'Portal web']]);
});

it('no elimina un elemento con referencias y dice cuáles', function (Closure $referencia, string $texto) {
    $elemento = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento());
    $referencia($elemento);

    $motivo = $this->servicio->impedimentoParaEliminar($elemento);

    expect($motivo)->toBe("No se puede eliminar: {$texto}.")
        ->and(Planificacion::errores(fn () => $this->servicio->eliminar($elemento)))->toBe(['elemento' => [$motivo]]);
})->with([
    'hijo' => [fn (ElementoAlcance $e) => ElementoAlcance::factory()->hijoDe($e)->create(), 'tiene 1 elemento dentro'],
    'actividades' => [fn (ElementoAlcance $e) => Actividad::factory()->count(2)->create(['proyecto_id' => $e->proyecto_id, 'elemento_alcance_id' => $e->id]), 'tiene 2 actividades del cronograma'],
    'RACI' => [fn (ElementoAlcance $e) => AsignacionRaci::factory()->create(['proyecto_id' => $e->proyecto_id, 'elemento_alcance_id' => $e->id]), 'tiene 1 asignación RACI'],
    'tarea' => [fn (ElementoAlcance $e) => Tarea::factory()->create(['proyecto_id' => $e->proyecto_id, 'elemento_alcance_id' => $e->id]), 'tiene 1 tarea'],
    'entregable al cliente' => [fn (ElementoAlcance $e) => EntregableProducto::factory()->create(['proyecto_id' => $e->proyecto_id, 'elemento_alcance_id' => $e->id]), 'tiene 1 entregable al cliente'],
]);

it('elimina un elemento sin referencias y reabre el entregable si era el último', function () {
    $elemento = $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento());
    $this->servicio->eliminar($elemento);

    expect(ElementoAlcance::query()->count())->toBe(0)
        ->and(Planificacion::entregableCompleto($this->proyecto, Planificacion::ALCANCE))->toBeFalse()
        ->and(Planificacion::cambios(Planificacion::registro('planificacion.elemento.eliminado'))['codigo'])->toBe(['1', null]);
});

it('no deja crear elementos sin enfoque', function () {
    PlanProyecto::query()->delete();

    expect(Planificacion::errores(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento())))
        ->toBe(['planificacion' => ['Elige antes el enfoque de desarrollo: decide qué tipos de elementos tiene el alcance.']]);
});

it('no guarda nada si la bitácora falla', function () {
    Planificacion::hacerFallarLaBitacora();

    expect(fn () => $this->servicio->crear($this->proyecto, Planificacion::datosDeElemento()))->toThrow(RuntimeException::class)
        ->and(ElementoAlcance::query()->count())->toBe(0);
});
