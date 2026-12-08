<?php

use App\Models\ElementoAlcance;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\TipoElementoAlcance as T;
use App\Services\Planificacion\ArbolAlcance;
use Illuminate\Support\Collection;

// Spec 006, FR-008 y FR-009; research D-12: reglas del árbol del alcance sin base de datos.

function nodo(string $id, string $codigo, T $tipo, ?string $padre = null, int $nivel = 1, int $orden = 1, ?int $puntos = null): ElementoAlcance
{
    $elemento = new ElementoAlcance(['codigo' => $codigo, 'nombre' => "Elemento {$codigo}", 'tipo' => $tipo, 'padre_id' => $padre, 'nivel' => $nivel, 'orden' => $orden, 'estimacion_puntos' => $puntos]);
    $elemento->id = $id;

    return $elemento;
}

function wbs(): Collection
{
    return collect([
        nodo('a', '1', T::Entregable, orden: 2),
        nodo('b', '1.1', T::Entregable, 'a', 2),
        nodo('c', '1.1.1', T::Entregable, 'b', 3),
        nodo('d', '1.1.1.1', T::PaqueteTrabajo, 'c', 4),
        nodo('e', '2', T::Entregable, orden: 1),
    ]);
}

it('permite los tipos que corresponden a cada enfoque', function () {
    expect(ArbolAlcance::tiposPermitidos(EnfoqueDesarrollo::Predictivo))->toBe([T::Entregable, T::PaqueteTrabajo])
        ->and(ArbolAlcance::tiposPermitidos(EnfoqueDesarrollo::Agil))->toBe([T::Epica, T::Historia])
        ->and(ArbolAlcance::tiposPermitidos(EnfoqueDesarrollo::Hibrido))->toBe(T::cases());
});

it('sabe qué tipos admiten elementos dentro', function () {
    expect(ArbolAlcance::admiteHijos(T::Entregable))->toBeTrue()
        ->and(ArbolAlcance::admiteHijos(T::Epica))->toBeTrue()
        ->and(ArbolAlcance::admiteHijos(T::PaqueteTrabajo))->toBeFalse()
        ->and(ArbolAlcance::admiteHijos(T::Historia))->toBeFalse();
});

it('acepta un padre válido y la raíz', function () {
    expect(ArbolAlcance::errorDePadre(null, null, wbs()))->toBeNull()
        ->and(ArbolAlcance::errorDePadre('b', null, wbs()))->toBeNull()
        ->and(ArbolAlcance::errorDePadre('a', 'e', wbs()))->toBeNull();
});

it('rechaza un padre que no admite hijos', function () {
    expect(ArbolAlcance::errorDePadre('d', null, wbs()))
        ->toBe('«1.1.1.1 Elemento 1.1.1.1» es un paquete de trabajo y no admite elementos dentro: elige otro padre.');
});

it('rechaza un padre inexistente', function () {
    expect(ArbolAlcance::errorDePadre('zz', null, wbs()))->toBe('Elige un elemento del alcance de este proyecto.');
});

it('rechaza pasar de cuatro niveles, también al mover un elemento con hijos', function () {
    $todos = wbs()
        ->push(nodo('g', '1.1.1.2', T::Entregable, 'c', 4))
        ->push(nodo('h', '2.1', T::Entregable, 'e', 2));

    expect(ArbolAlcance::errorDePadre('c', null, $todos))->toBeNull()
        ->and(ArbolAlcance::errorDePadre('g', null, $todos))->toBe(ArbolAlcance::MENSAJE_NIVELES)
        // «1.1» tiene dos niveles por debajo: dentro de «2» llega al nivel 4; dentro de «2.1», al 5.
        ->and(ArbolAlcance::errorDePadre('e', 'b', $todos))->toBeNull()
        ->and(ArbolAlcance::errorDePadre('h', 'b', $todos))->toBe(ArbolAlcance::MENSAJE_NIVELES);
});

it('rechaza los ciclos: el propio elemento o uno de sus descendientes', function () {
    $mensaje = 'Un elemento no puede ir dentro de sí mismo ni de uno de sus elementos: elige otro padre.';

    expect(ArbolAlcance::errorDePadre('a', 'a', wbs()))->toBe($mensaje)
        ->and(ArbolAlcance::errorDePadre('c', 'a', wbs()))->toBe($mensaje);
});

it('devuelve los descendientes y la profundidad del subárbol', function () {
    expect(array_map(fn ($e) => $e->id, ArbolAlcance::descendientes('a', wbs())))->toBe(['b', 'c', 'd'])
        ->and(ArbolAlcance::profundidad('a', wbs()))->toBe(4)
        ->and(ArbolAlcance::profundidad('e', wbs()))->toBe(1);
});

it('ordena el árbol por orden y después por código, y suma los puntos de las épicas', function () {
    $backlog = collect([
        nodo('e1', 'E1', T::Epica, orden: 2),
        nodo('h2', 'HU-02', T::Historia, 'e1', 2, 2, 5),
        nodo('h1', 'HU-01', T::Historia, 'e1', 2, 1, 3),
        nodo('e2', 'E2', T::Epica, orden: 1),
        nodo('h3', 'HU-03', T::Historia, 'e2', 2, 1, 8),
        nodo('h4', 'HU-04', T::Historia, 'e2', 2, 1, null),
    ]);

    $arbol = ArbolAlcance::arbol($backlog);

    expect(array_map(fn ($n) => $n['elemento']->codigo, $arbol))->toBe(['E2', 'E1'])
        ->and(array_map(fn ($n) => $n['elemento']->codigo, $arbol[1]['hijos']))->toBe(['HU-01', 'HU-02'])
        ->and(array_map(fn ($n) => $n['elemento']->codigo, $arbol[0]['hijos']))->toBe(['HU-03', 'HU-04'])
        ->and($arbol[1]['puntos'])->toBe(8)
        ->and($arbol[0]['puntos'])->toBe(8)
        ->and($arbol[1]['hijos'][0]['puntos'])->toBe(3);
});

it('lista los elementos en el orden del árbol', function () {
    expect(array_map(fn ($e) => $e->codigo, ArbolAlcance::enOrden(wbs())))->toBe(['2', '1', '1.1', '1.1.1', '1.1.1.1']);
});
