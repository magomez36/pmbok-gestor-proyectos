<?php

use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use App\Models\Enums\TipoTransicion;

// Spec 003: enumeraciones del ciclo de vida (data-model.md → proyectos.fase, proyectos.estado,
// proyectos.transiciones[].tipo, definiciones_entregables.dominios y .modo; FR-011, FR-012).

it('tiene las cinco fases en orden con su etiqueta y su número', function () {
    expect(array_map(fn (Fase $fase) => $fase->value, Fase::enOrden()))
        ->toBe(['inicio', 'planificacion', 'ejecucion', 'seguimiento_control', 'cierre'])
        ->and(array_map(fn (Fase $fase) => $fase->etiqueta(), Fase::enOrden()))
        ->toBe(['Inicio', 'Planificación', 'Ejecución', 'Seguimiento y control', 'Cierre'])
        ->and(array_map(fn (Fase $fase) => $fase->numero(), Fase::enOrden()))
        ->toBe([1, 2, 3, 4, 5]);
});

it('sabe cuál es la fase siguiente y la anterior, sin saltos', function () {
    expect(Fase::Inicio->siguiente())->toBe(Fase::Planificacion)
        ->and(Fase::Planificacion->siguiente())->toBe(Fase::Ejecucion)
        ->and(Fase::Ejecucion->siguiente())->toBe(Fase::SeguimientoControl)
        ->and(Fase::SeguimientoControl->siguiente())->toBe(Fase::Cierre)
        ->and(Fase::Cierre->siguiente())->toBeNull()
        ->and(Fase::Inicio->anterior())->toBeNull()
        ->and(Fase::Planificacion->anterior())->toBe(Fase::Inicio)
        ->and(Fase::Cierre->anterior())->toBe(Fase::SeguimientoControl);
});

it('tiene los tres estados de un proyecto', function () {
    expect(array_map(fn (EstadoProyecto $estado) => [$estado->value, $estado->etiqueta()], EstadoProyecto::cases()))
        ->toBe([['en_curso', 'En curso'], ['en_pausa', 'En pausa'], ['cerrado', 'Cerrado']]);
});

it('tiene los ocho dominios de desempeño del PMBOK 7', function () {
    expect(array_map(fn (DominioDesempeno $dominio) => [$dominio->value, $dominio->etiqueta()], DominioDesempeno::cases()))
        ->toBe([
            ['interesados', 'Interesados'],
            ['equipo', 'Equipo'],
            ['enfoque_ciclo_vida', 'Enfoque de desarrollo y ciclo de vida'],
            ['planificacion', 'Planificación'],
            ['trabajo_proyecto', 'Trabajo del proyecto'],
            ['entrega', 'Entrega'],
            ['medicion', 'Medición'],
            ['incertidumbre', 'Incertidumbre'],
        ]);
});

it('tiene los dos modos de cumplimiento de un entregable', function () {
    expect(array_map(fn (ModoCumplimiento $modo) => [$modo->value, $modo->etiqueta()], ModoCumplimiento::cases()))
        ->toBe([['automatico', 'Automático'], ['manual', 'Manual']]);
});

it('tiene los tres tipos de transición de fase', function () {
    expect(array_map(fn (TipoTransicion $tipo) => [$tipo->value, $tipo->etiqueta()], TipoTransicion::cases()))
        ->toBe([['avance', 'Avance'], ['retroceso', 'Retroceso'], ['cierre', 'Cierre del proyecto']]);
});
