<?php

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoTransicion;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Portafolio\Fases\MotorFases;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Portafolio\Soporte\Fases;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 3: el gerente avanza, retrocede y cierra con la aprobación registrada y la
// auditoría (FR-016, FR-017, FR-019 a FR-021; contracts/motor-fases.md; research D-01, D-02, D-13).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    Auth::login($this->gerente);
    $this->motor = app(MotorFases::class);
});

/** @return array<string, list<string>> */
function erroresDeFase(callable $accion): array
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return $error->errors();
    }

    return [];
}

it('avanza exactamente a la fase siguiente y registra la aprobación en el historial', function () {
    $this->freezeSecond();
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Fases::completarObligatorios($proyecto);

    $resultado = $this->motor->avanzar($proyecto, Fase::Inicio, Fases::aprobacion(CarbonImmutable::parse('2026-12-01')));

    $guardado = Proyecto::query()->findOrFail($proyecto->id);
    $transicion = $guardado->transiciones[0];
    expect($resultado->fase)->toBe(Fase::Planificacion)
        ->and($guardado->fase)->toBe(Fase::Planificacion)
        ->and($guardado->estado)->toBe(EstadoProyecto::EnCurso)
        ->and($guardado->fase_iniciada_en->equalTo(now()))->toBeTrue()
        ->and($guardado->transiciones)->toHaveCount(1)
        ->and($transicion['tipo'])->toBe('avance')
        ->and($transicion['desde'])->toBe('inicio')
        ->and($transicion['hacia'])->toBe('planificacion')
        ->and($transicion['aprobacion'])->toBe(['fecha' => '2026-12-01', 'nombre' => 'Rosa Vega', 'rol' => 'Sponsor'])
        ->and($transicion['comentario'])->toBe('Acta aprobada en el comité de dirección.')
        ->and($transicion['registrada_por'])->toBe(['id' => (string) $this->gerente->getKey(), 'nombre' => 'Ana Torres'])
        ->and(CarbonImmutable::parse($transicion['registrada_en'])->equalTo(now()))->toBeTrue()
        ->and($transicion['entregables_completos'])->toBe(['inicio.acta_constitucion', 'inicio.registro_interesados'])
        ->and($transicion['id'])->toBeString()->not->toBeEmpty();

    $registro = RegistroAuditoria::query()->sole();
    expect($registro->accion)->toBe('portafolio.fase.avanzada')
        ->and($registro->proyecto_id)->toBe($proyecto->id)
        ->and($registro->cambios)->toBe([['campo' => 'fase', 'anterior' => 'inicio', 'nuevo' => 'planificacion']])
        ->and($registro->datos)->toBe(['aprobacion' => ['fecha' => '2026-12-01', 'nombre' => 'Rosa Vega', 'rol' => 'Sponsor'], 'comentario' => 'Acta aprobada en el comité de dirección.']);
});

it('no avanza si faltan obligatorios y nombra los que faltan', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();

    expect(erroresDeFase(fn () => $this->motor->avanzar($proyecto, Fase::Inicio, Fases::aprobacion())))
        ->toBe(['fase' => ['Faltan entregables obligatorios: Acta de constitución aprobada por el sponsor y Registro de interesados con su poder e interés.']])
        ->and($proyecto->refresh()->fase)->toBe(Fase::Inicio)
        ->and(RegistroAuditoria::query()->count())->toBe(0);
});

it('recorre las cinco fases sin saltarse ninguna y cierra el proyecto en Cierre', function () {
    $this->freezeSecond();
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();

    foreach (Fase::enOrden() as $fase) {
        Fases::completarObligatorios($proyecto, $fase);
        $proyecto = $this->motor->avanzar($proyecto, $fase, Fases::aprobacion());
    }

    expect($proyecto->estado)->toBe(EstadoProyecto::Cerrado)
        ->and($proyecto->fase)->toBe(Fase::Cierre)
        ->and($proyecto->cerrado_en->equalTo(now()))->toBeTrue()
        ->and(array_column($proyecto->transiciones, 'tipo'))->toBe(['avance', 'avance', 'avance', 'avance', 'cierre'])
        ->and(array_column($proyecto->transiciones, 'hacia'))->toBe(['planificacion', 'ejecucion', 'seguimiento_control', 'cierre', null])
        ->and($proyecto->transiciones[4]['entregables_completos'])->toBe(['cierre.aceptacion_entregables', 'cierre.informe_final', 'cierre.lecciones_aprendidas']);

    $cierre = RegistroAuditoria::query()->where('accion', 'portafolio.proyecto.cerrado')->sole();
    expect(collect($cierre->cambios)->pluck('campo')->all())->toBe(['estado', 'cerrado_en'])
        ->and($cierre->cambios[0])->toBe(['campo' => 'estado', 'anterior' => 'en_curso', 'nuevo' => 'cerrado'])
        ->and($cierre->datos['aprobacion']['nombre'])->toBe('Rosa Vega')
        ->and(RegistroAuditoria::query()->where('accion', 'portafolio.fase.avanzada')->count())->toBe(4);
});

it('retrocede una sola fase con el motivo, sin aprobación, y lo registra', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
    $historial = count($proyecto->transiciones);

    $resultado = $this->motor->retroceder($proyecto, Fase::Ejecucion, 'El cliente cambió el alcance: hay que replanificar.');

    $transicion = $resultado->transiciones[$historial];
    expect($resultado->fase)->toBe(Fase::Planificacion)
        ->and($resultado->transiciones)->toHaveCount($historial + 1)
        ->and($transicion['tipo'])->toBe(TipoTransicion::Retroceso->value)
        ->and($transicion['desde'])->toBe('ejecucion')
        ->and($transicion['hacia'])->toBe('planificacion')
        ->and($transicion['aprobacion'])->toBeNull()
        ->and($transicion['comentario'])->toBe('El cliente cambió el alcance: hay que replanificar.')
        ->and($transicion['entregables_completos'])->toBe([]);

    $registro = RegistroAuditoria::query()->sole();
    expect($registro->accion)->toBe('portafolio.fase.retrocedida')
        ->and($registro->cambios)->toBe([['campo' => 'fase', 'anterior' => 'ejecucion', 'nuevo' => 'planificacion']])
        ->and($registro->datos)->toBe(['motivo' => 'El cliente cambió el alcance: hay que replanificar.']);
});

it('no retrocede desde Inicio', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();

    expect(erroresDeFase(fn () => $this->motor->retroceder($proyecto, Fase::Inicio, 'Motivo.')))
        ->toBe(['fase' => ['El proyecto está en la primera fase.']]);
});

it('no cambia de fase un proyecto en pausa ni uno cerrado', function (string $caso, string $mensaje) {
    $proyecto = $caso === 'pausa'
        ? Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->enPausa()->create()
        : Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create();
    Fases::completarObligatorios($proyecto);
    $transiciones = count($proyecto->transiciones);

    expect(erroresDeFase(fn () => $this->motor->avanzar($proyecto, $proyecto->fase, Fases::aprobacion())))->toBe(['fase' => [$mensaje]])
        ->and(erroresDeFase(fn () => $this->motor->retroceder($proyecto, $proyecto->fase, 'Motivo.')))->toBe(['fase' => [$mensaje]])
        ->and(count($proyecto->refresh()->transiciones))->toBe($transiciones);
})->with([
    ['pausa', 'El proyecto está en pausa: no se puede cambiar de fase.'],
    ['cerrado', 'El proyecto está cerrado.'],
]);

it('no cambia la fase si la bitácora falla', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Fases::completarObligatorios($proyecto);
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    expect(fn () => $this->motor->avanzar($proyecto, Fase::Inicio, Fases::aprobacion()))->toThrow(RuntimeException::class);

    $guardado = Proyecto::query()->findOrFail($proyecto->id);
    expect($guardado->fase)->toBe(Fase::Inicio)
        ->and($guardado->transiciones)->toBe([]);
});
