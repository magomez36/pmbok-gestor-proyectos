<?php

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Portafolio\Fases\MotorFases;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Portafolio\Soporte\Fases;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 4: el detalle muestra los entregables de la fase actual y el historial de fases
// (FR-021, FR-024; contracts/rutas-http.md → "Portafolio").

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-03-15 15:00', 'UTC'));
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
});

it('lista los entregables activos de la fase actual con dominios, obligatoriedad y estado', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    DefinicionEntregable::factory()->opcional()->create(['nombre' => 'Reunión de arranque', 'dominios' => [DominioDesempeno::Equipo, DominioDesempeno::Interesados]]);
    DefinicionEntregable::factory()->inactivo()->create(['nombre' => 'Entregable retirado']);
    EntregableProyecto::factory()->for($proyecto)->create([
        'clave' => 'inicio.registro_interesados', 'fase' => Fase::Inicio, 'completado' => true,
        'completado_en' => CarbonImmutable::parse('2026-03-10 17:00', 'UTC'), 'completado_por' => ['id' => null, 'nombre' => 'Ana Torres'],
        'comentario' => 'Hay 4 interesados registrados.',
    ]);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $proyecto))->assertOk()->getContent();

    expect($html)->toContain('Entregables de Inicio')
        ->and($html)->toContain('Acta de constitución aprobada por el sponsor')
        ->and($html)->toContain('Registro de interesados con su poder e interés')
        ->and($html)->toContain('Reunión de arranque')
        ->and($html)->not->toContain('Entregable retirado')
        ->and($html)->toContain('Equipo, Interesados')
        ->and($html)->toContain('Obligatorio')
        ->and($html)->toContain('Opcional')
        ->and($html)->toContain('Pendiente')
        ->and($html)->toContain('Completo')
        ->and($html)->toContain('10/03/2026 12:00')
        ->and($html)->toContain('Hay 4 interesados registrados.');
});

it('lista el historial de fases de la más reciente a la más antigua', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Auth::login($this->gerente);
    $motor = app(MotorFases::class);
    Fases::completarObligatorios($proyecto);
    $proyecto = $motor->avanzar($proyecto, Fase::Inicio, Fases::aprobacion(CarbonImmutable::parse('2026-03-12')));
    $this->travel(1)->days();
    $proyecto = $motor->retroceder($proyecto, Fase::Planificacion, 'Faltaba un interesado clave.');

    $html = $this->actingAs($this->gerente)->get(route('proyectos.show', $proyecto))->assertOk()->getContent();

    $retroceso = mb_strpos($html, 'Faltaba un interesado clave.');
    $avance = mb_strpos($html, 'Acta aprobada en el comité de dirección.');
    expect($html)->toContain('Historial de fases')
        ->and($html)->toContain('2 cambios de fase, del más reciente al más antiguo')
        ->and($retroceso)->not->toBeFalse()
        ->and($avance)->not->toBeFalse()
        ->and($retroceso)->toBeLessThan($avance)
        ->and($html)->toContain('Retroceso')
        ->and($html)->toContain('Avance')
        ->and($html)->toContain('Rosa Vega (Sponsor)')
        ->and($html)->toContain('12/03/2026')
        ->and($html)->toContain('Sin aprobación')
        ->and($html)->toContain('Ana Torres')
        ->and($html)->toContain('16/03/2026 10:00');
});

it('muestra un estado vacío si el proyecto todavía no ha cambiado de fase', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();

    $this->actingAs($this->gerente)->get(route('proyectos.show', $proyecto))
        ->assertSeeText('Todavía no hay cambios de fase.');
});

it('muestra el cierre en el historial de un proyecto cerrado', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create();

    $this->actingAs($this->gerente)->get(route('proyectos.show', $proyecto))
        ->assertSeeText('Cierre del proyecto')
        ->assertSeeText('Proyecto cerrado');
});
