<?php

use App\Models\Catalogo;
use App\Models\DefinicionEntregable;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use App\Models\Enums\PerspectivaCmi;
use App\Models\Enums\SentidoIndicador;
use App\Models\Enums\UnidadIndicador;
use App\Models\IndicadorKpi;
use App\Services\Portafolio\Fases\CatalogoInicial;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003: catálogo inicial de entregables, indicadores y valores (data-model.md →
// definiciones_entregables, indicadores_kpi, catalogos; research D-12; FR-012, FR-013).

it('siembra los 22 entregables del catálogo inicial, en modo automático y en orden', function () {
    app(CatalogoInicial::class)->sembrar();

    $porFase = [];
    foreach (DefinicionEntregable::query()->orderBy('fase')->orderBy('orden')->get() as $definicion) {
        $porFase[$definicion->fase->value][] = $definicion->clave;
    }

    expect(DefinicionEntregable::query()->count())->toBe(22)
        ->and(DefinicionEntregable::query()->where('modo', 'automatico')->where('activo', true)->count())->toBe(22)
        ->and($porFase['inicio'])->toBe(['inicio.acta_constitucion', 'inicio.registro_interesados'])
        ->and($porFase['planificacion'])->toHaveCount(9)
        ->and($porFase['ejecucion'])->toBe(['ejecucion.tareas', 'ejecucion.registro_trabajo', 'ejecucion.registro_incidentes', 'ejecucion.entregas_cliente'])
        ->and($porFase['seguimiento_control'])->toBe(['control.valor_ganado', 'control.control_cambios', 'control.seguimiento_riesgos', 'control.lecciones_en_curso'])
        ->and($porFase['cierre'])->toBe(['cierre.aceptacion_entregables', 'cierre.informe_final', 'cierre.lecciones_aprendidas']);
});

it('guarda cada entregable con su fase, sus dominios, su obligatoriedad y su spec', function () {
    app(CatalogoInicial::class)->sembrar();

    $acta = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();
    $incidentes = DefinicionEntregable::query()->where('clave', 'ejecucion.registro_incidentes')->firstOrFail();

    expect($acta->fase)->toBe(Fase::Inicio)
        ->and($acta->nombre)->toBe('Acta de constitución aprobada por el sponsor')
        ->and($acta->dominios)->toBe([DominioDesempeno::EnfoqueCicloVida, DominioDesempeno::Interesados])
        ->and($acta->obligatorio)->toBeTrue()
        ->and($acta->modo)->toBe(ModoCumplimiento::Automatico)
        ->and($acta->spec)->toBe('004')
        ->and($acta->descripcion)->not->toBe('')
        ->and($incidentes->obligatorio)->toBeFalse()
        ->and(DefinicionEntregable::query()->where('clave', 'control.lecciones_en_curso')->value('obligatorio'))->toBeFalse()
        ->and(DefinicionEntregable::query()->where('obligatorio', true)->count())->toBe(20);

    foreach (DefinicionEntregable::query()->get() as $definicion) {
        expect($definicion->dominios)->not->toBeEmpty();
    }
});

it('siembra los 14 indicadores del cuadro de mando con su meta y sus umbrales', function () {
    app(CatalogoInicial::class)->sembrar();

    $cpi = IndicadorKpi::query()->where('clave', 'cpi')->firstOrFail();
    $desviacion = IndicadorKpi::query()->where('clave', 'desviacion_presupuesto')->firstOrFail();

    expect(IndicadorKpi::query()->count())->toBe(14)
        ->and(IndicadorKpi::query()->orderBy('perspectiva')->orderBy('orden')->pluck('clave')->sort()->values()->all())->toBe(collect([
            'cpi', 'desviacion_presupuesto', 'eac_frente_bac', 'entregables_aceptados', 'satisfaccion_sponsor',
            'incidentes_cliente_abiertos', 'spi', 'hitos_cumplidos', 'cambios_aprobados', 'cambios_rechazados',
            'riesgos_altos_abiertos', 'lecciones_registradas', 'horas_capacitacion', 'rotacion_equipo',
        ])->sort()->values()->all())
        ->and($cpi->perspectiva)->toBe(PerspectivaCmi::Financiera)
        ->and($cpi->unidad)->toBe(UnidadIndicador::Indice)
        ->and($cpi->sentido)->toBe(SentidoIndicador::MayorEsMejor)
        ->and([$cpi->meta, $cpi->umbral_verde, $cpi->umbral_amarillo])->toBe([1.0, 0.95, 0.85])
        ->and($desviacion->sentido)->toBe(SentidoIndicador::MenorEsMejor)
        ->and([$desviacion->meta, $desviacion->umbral_verde, $desviacion->umbral_amarillo])->toBe([0.0, 5.0, 15.0])
        ->and(IndicadorKpi::query()->where('perspectiva', 'aprendizaje')->count())->toBe(3);
});

it('siembra los cuatro catálogos de valores', function () {
    app(CatalogoInicial::class)->sembrar();

    $riesgos = Catalogo::query()->where('tipo', 'tipos_riesgo')->firstOrFail();

    expect(Catalogo::query()->pluck('tipo')->sort()->values()->all())->toBe(['categorias_leccion', 'categorias_presupuesto', 'tipos_costo', 'tipos_riesgo'])
        ->and(array_column($riesgos->valores, 'clave'))->toBe(['tecnico', 'externo', 'organizacional', 'gestion'])
        ->and($riesgos->valores[3])->toBe(['clave' => 'gestion', 'nombre' => 'De gestión del proyecto', 'activo' => true])
        ->and(Catalogo::claves('categorias_presupuesto'))->toBe(['personal', 'equipos', 'software', 'servicios', 'capacitacion', 'contingencia', 'otros']);
});

it('es idempotente y no pisa los cambios del Superadmin', function () {
    $catalogo = app(CatalogoInicial::class);
    $catalogo->sembrar();

    DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail()->update(['obligatorio' => false, 'nombre' => 'Acta firmada']);
    IndicadorKpi::query()->where('clave', 'cpi')->firstOrFail()->update(['umbral_verde' => 0.9]);

    $catalogo->sembrar();

    $acta = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

    expect(DefinicionEntregable::query()->count())->toBe(22)
        ->and(IndicadorKpi::query()->count())->toBe(14)
        ->and(Catalogo::query()->count())->toBe(4)
        ->and($acta->obligatorio)->toBeFalse()
        ->and($acta->nombre)->toBe('Acta firmada')
        ->and(IndicadorKpi::query()->where('clave', 'cpi')->value('umbral_verde'))->toBe(0.9);
});

it('se siembra con su seeder en cualquier entorno, también en producción', function () {
    app()->detectEnvironment(fn () => 'production');

    // db:seed pide confirmación en producción; aquí se ejecuta el seeder directamente.
    app(CatalogoInicialSeeder::class)->setContainer(app())->__invoke();

    expect(app()->environment())->toBe('production')
        ->and(DefinicionEntregable::query()->count())->toBe(22)
        ->and(IndicadorKpi::query()->count())->toBe(14);
});
