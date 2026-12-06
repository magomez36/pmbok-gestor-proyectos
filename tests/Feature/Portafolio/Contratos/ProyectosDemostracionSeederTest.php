<?php

use App\Models\ActaConstitucion;
use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\EstadoActa;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoLineaBase;
use App\Models\InformeCierre;
use App\Models\Interesado;
use App\Models\LeccionAprendida;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\RegistroHoras;
use App\Models\SolicitudCambio;
use App\Models\Tarea;
use App\Models\User;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 7: los 5 proyectos de demostración (research D-18; contracts/modelos-y-datos-de-prueba.md;
// FR-033, SC-006).

beforeEach(function () {
    $this->seed([UsuariosDePruebaSeeder::class, CatalogoInicialSeeder::class, ProyectosDemostracionSeeder::class]);
});

function demo(string $codigo): Proyecto
{
    return Proyecto::query()->where('codigo', $codigo)->firstOrFail();
}

function gerenteDe(Proyecto $proyecto): string
{
    return User::query()->findOrFail($proyecto->gerente_id)->email;
}

it('crea los 5 proyectos con su gerente, su fase y su estado', function () {
    $esperados = [
        'PRY-001' => ['Portal de admisiones en línea', 'gerente1@pmbok.local', Fase::Inicio, EstadoProyecto::EnCurso],
        'PRY-002' => ['App móvil de bienestar estudiantil', 'gerente2@pmbok.local', Fase::Planificacion, EstadoProyecto::EnCurso],
        'PRY-003' => ['Sistema de gestión de laboratorios', 'gerente3@pmbok.local', Fase::Ejecucion, EstadoProyecto::EnCurso],
        'PRY-004' => ['Migración del ERP académico', 'gerente1@pmbok.local', Fase::SeguimientoControl, EstadoProyecto::EnPausa],
        'PRY-005' => ['Plataforma de biblioteca digital', 'gerente2@pmbok.local', Fase::Cierre, EstadoProyecto::Cerrado],
    ];

    expect(Proyecto::query()->count())->toBe(5)
        ->and(ProyectosDemostracionSeeder::CODIGOS)->toBe(array_keys($esperados));

    foreach ($esperados as $codigo => [$nombre, $gerente, $fase, $estado]) {
        $proyecto = demo($codigo);

        expect($proyecto->nombre)->toBe($nombre)
            ->and(gerenteDe($proyecto))->toBe($gerente)
            ->and($proyecto->fase)->toBe($fase)
            ->and($proyecto->estado)->toBe($estado);
    }
});

it('tiene un historial de fases coherente con la fase actual, con la aprobación de cada paso', function () {
    foreach (ProyectosDemostracionSeeder::CODIGOS as $codigo) {
        $proyecto = demo($codigo);
        $fase = Fase::Inicio;

        foreach ($proyecto->transiciones as $transicion) {
            expect($transicion['desde'])->toBe($fase->value);

            $fase = match ($transicion['tipo']) {
                'avance' => $fase->siguiente(),
                'retroceso' => $fase->anterior(),
                'cierre' => $fase,
            };

            expect($transicion['hacia'])->toBe($transicion['tipo'] === 'cierre' ? null : $fase->value)
                ->and($transicion['comentario'])->not->toBe('')
                ->and($transicion['registrada_por']['id'])->toBe($proyecto->gerente_id);

            if ($transicion['tipo'] === 'retroceso') {
                expect($transicion['aprobacion'])->toBeNull();
            } else {
                expect($transicion['aprobacion'])->toHaveKeys(['fecha', 'nombre', 'rol'])
                    ->and($transicion['entregables_completos'])->not->toBeEmpty();
            }
        }

        expect($fase)->toBe($proyecto->fase);
    }

    expect(collect(demo('PRY-004')->transiciones)->pluck('tipo')->all())->toBe(['avance', 'avance', 'avance', 'retroceso', 'avance'])
        ->and(collect(demo('PRY-005')->transiciones)->pluck('tipo')->all())->toBe(['avance', 'avance', 'avance', 'avance', 'cierre'])
        ->and(demo('PRY-001')->transiciones)->toBe([]);
});

it('deja PRY-001 con el acta pendiente y PRY-002 con todos sus obligatorios completos', function () {
    $pendientes = function (Proyecto $proyecto): array {
        $completas = EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('completado', true)->pluck('clave')->all();

        return DefinicionEntregable::query()->where('fase', $proyecto->fase->value)->where('obligatorio', true)->where('activo', true)
            ->whereNotIn('clave', $completas)->orderBy('orden')->pluck('clave')->all();
    };

    expect($pendientes(demo('PRY-001')))->toBe(['inicio.acta_constitucion'])
        ->and($pendientes(demo('PRY-002')))->toBe([])
        ->and($pendientes(demo('PRY-003')))->not->toBeEmpty()
        ->and($pendientes(demo('PRY-004')))->not->toBeEmpty();
});

it('da a cada proyecto la información de las fases que ya recorrió y ninguna de las siguientes', function () {
    [$p1, $p2, $p3, $p4, $p5] = array_map(demo(...), ProyectosDemostracionSeeder::CODIGOS);

    expect($p1->acta->estado)->toBe(EstadoActa::Borrador)
        ->and($p1->interesados)->toHaveCount(4)
        ->and($p1->plan)->toBeNull()
        ->and($p1->actividades)->toHaveCount(0)
        ->and($p2->acta->estado)->toBe(EstadoActa::Aprobada)
        ->and($p2->plan)->toBeInstanceOf(PlanProyecto::class)
        ->and($p2->lineasBase)->toHaveCount(3)
        ->and($p2->tareas)->toHaveCount(0)
        ->and($p2->registrosHoras)->toHaveCount(0)
        ->and($p3->tareas)->not->toBeEmpty()
        ->and($p3->registrosHoras)->not->toBeEmpty()
        ->and($p3->incidentes)->not->toBeEmpty()
        ->and($p3->solicitudesCambio)->toHaveCount(0)
        ->and($p3->lecciones)->toHaveCount(1)
        ->and($p3->informeCierre)->toBeNull()
        ->and($p4->lineasBase()->where('tipo', 'cronograma')->count())->toBe(2)
        ->and($p4->lineasBase()->where('tipo', 'cronograma')->where('vigente', true)->value('version'))->toBe(2)
        ->and($p4->solicitudesCambio->pluck('estado.value')->sort()->values()->all())->toBe(['aprobada', 'en_analisis'])
        ->and($p4->lecciones)->toHaveCount(3)
        ->and($p5->informeCierre)->toBeInstanceOf(InformeCierre::class)
        ->and($p5->informeCierre->aprobado_en)->not->toBeNull()
        ->and($p5->lecciones->every(fn (LeccionAprendida $l) => $l->consolidada))->toBeTrue()
        ->and($p5->entregablesProducto->every(fn ($e) => $e->estado->value === 'aceptado'))->toBeTrue()
        ->and($p5->solicitudesCambio->pluck('estado.value')->sort()->values()->all())->toBe(['aprobada', 'rechazada']);

    foreach ([$p3, $p4, $p5] as $proyecto) {
        expect(MedicionKpi::query()->where('proyecto_id', $proyecto->id)->distinct('fecha_corte')->get())->toHaveCount(3);
    }

    foreach ([$p2, $p3, $p4, $p5] as $proyecto) {
        foreach (TipoLineaBase::cases() as $tipo) {
            expect(LineaBase::query()->where('proyecto_id', $proyecto->id)->where('tipo', $tipo->value)->where('vigente', true)->count())->toBe(1);
        }
    }
});

it('marca completos los entregables de las fases superadas', function () {
    $completas = fn (Proyecto $p) => EntregableProyecto::query()->where('proyecto_id', $p->id)->where('completado', true)->pluck('clave')->all();

    expect($completas(demo('PRY-001')))->toBe(['inicio.registro_interesados'])
        ->and($completas(demo('PRY-005')))->toContain('cierre.informe_final', 'inicio.acta_constitucion', 'control.valor_ganado')
        ->and(EntregableProyecto::query()->where('proyecto_id', demo('PRY-005')->id)->where('completado', false)->count())->toBe(0);
});

it('es idempotente: una segunda carga no duplica nada', function () {
    $antes = [Proyecto::query()->count(), Tarea::query()->count(), RegistroHoras::query()->count(), Interesado::query()->count(), ActaConstitucion::query()->count(), SolicitudCambio::query()->count()];

    $this->seed(ProyectosDemostracionSeeder::class);

    expect([Proyecto::query()->count(), Tarea::query()->count(), RegistroHoras::query()->count(), Interesado::query()->count(), ActaConstitucion::query()->count(), SolicitudCambio::query()->count()])->toBe($antes);
});

it('no carga nada fuera de local y testing', function () {
    Proyecto::query()->delete();
    app()->detectEnvironment(fn () => 'production');

    app(ProyectosDemostracionSeeder::class)->setContainer(app())->__invoke();

    expect(Proyecto::query()->count())->toBe(0);
});
