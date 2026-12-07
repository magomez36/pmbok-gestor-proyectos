<?php

use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\EstadoSolicitudCambio as Estado;
use App\Models\Enums\TipoLineaBase as Linea;
use App\Models\LineaBase;
use App\Models\PartidaPresupuesto;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudCambio;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Control\CambiosService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Control\Soporte\Escenario;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008, historia 2: trámite de una solicitud de cambio y versiones de las líneas base (FR-006 a FR-010, FR-015,
// FR-017, FR-018, SC-003; research D-01 a D-04, D-08, D-12).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->e = new Escenario;
    $this->actingAs($this->e->gerente);
    $this->servicio = app(CambiosService::class);
    $this->datos = ['titulo' => 'Pago con tarjeta', 'descripcion' => 'Lo pide el área financiera.', 'justificacion' => 'Norma nueva.'];
    $this->aprobacion = fn (array $mas = []) => ['comentario' => 'Aprobada por el comité.', 'elemento_id' => null, 'elemento_nombre' => null, 'actividades' => [], 'actividad_costo_id' => null, 'categoria' => null, ...$mas];
    $this->errores = function (Closure $operacion): array {
        try {
            $operacion();
        } catch (ValidationException $error) {
            return array_keys($error->errors());
        }

        return [];
    };
});

it('registra la solicitud con el código siguiente y deja pendiente el entregable', function () {
    SolicitudCambio::factory()->aprobada()->create(['proyecto_id' => $this->e->proyecto->id, 'codigo' => 'SC-09']);

    $solicitud = $this->servicio->registrar($this->e->proyecto, $this->datos);

    expect($solicitud->codigo)->toBe('SC-10')
        ->and($solicitud->estado)->toBe(Estado::Registrada)
        ->and($solicitud->solicitada_por['nombre'])->toBe($this->e->gerente->name)
        ->and($solicitud->lineas_afectadas)->toBe([])
        ->and($this->e->entregable('control.control_cambios'))->toBeFalse()
        ->and(RegistroAuditoria::query()->where('accion', 'control.cambio.registrado')->where('proyecto_id', $this->e->proyecto->id)->count())->toBe(1);
});

it('no registra solicitudes sin líneas base ni en un proyecto cerrado', function () {
    $cerrado = new Escenario;
    $cerrado->proyecto->forceFill(['estado' => EstadoProyecto::Cerrado])->save();
    LineaBase::query()->where('proyecto_id', $this->e->proyecto->id)->delete();

    expect(($this->errores)(fn () => $this->servicio->registrar($this->e->proyecto, $this->datos)))->toBe(['cambio'])
        ->and(($this->errores)(fn () => $this->servicio->registrar($cerrado->proyecto, $this->datos)))->toBe(['proyecto'])
        ->and(SolicitudCambio::query()->count())->toBe(0);
});

it('guarda el análisis y pasa a "En análisis"', function () {
    $solicitud = $this->servicio->registrar($this->e->proyecto, $this->datos);
    $impacto = ['alcance' => 'Un módulo.', 'cronograma_dias' => 10, 'costo_centavos' => 0, 'riesgos' => 'Más carga.', 'calidad' => 'Ninguno.'];

    $this->servicio->analizar($solicitud, [Linea::Cronograma], $impacto);

    expect($solicitud->fresh()->estado)->toBe(Estado::EnAnalisis)
        ->and($solicitud->fresh()->lineas_afectadas)->toBe([Linea::Cronograma])
        ->and($solicitud->fresh()->impacto)->toBe($impacto);
});

it('exige el análisis antes de decidir y no cambia lo decidido', function () {
    $sinAnalizar = $this->servicio->registrar($this->e->proyecto, $this->datos);
    $decidida = SolicitudCambio::factory()->rechazada()->create(['proyecto_id' => $this->e->proyecto->id, 'codigo' => 'SC-50']);

    expect(($this->errores)(fn () => $this->servicio->aprobar($sinAnalizar, ($this->aprobacion)())))->toBe(['cambio'])
        ->and(($this->errores)(fn () => $this->servicio->rechazar($sinAnalizar, 'No.')))->toBe(['cambio'])
        ->and(($this->errores)(fn () => $this->servicio->editar($decidida, $this->datos)))->toBe(['cambio'])
        ->and(($this->errores)(fn () => $this->servicio->analizar($decidida, [], [])))->toBe(['cambio'])
        ->and(($this->errores)(fn () => $this->servicio->aprobar($decidida, ($this->aprobacion)())))->toBe(['cambio'])
        ->and(LineaBase::query()->count())->toBe(3);
});

it('rechaza con un comentario, sin tocar las líneas base, y resuelve el entregable', function () {
    $solicitud = $this->e->solicitud(dias: 10);

    $this->servicio->rechazar($solicitud, 'No cabe en el plazo.');

    expect($solicitud->fresh()->estado)->toBe(Estado::Rechazada)
        ->and($solicitud->fresh()->decision['comentario'])->toBe('No cabe en el plazo.')
        ->and($solicitud->fresh()->decision['por']['nombre'])->toBe($this->e->gerente->name)
        ->and(LineaBase::query()->count())->toBe(3)
        ->and($this->e->entregable('control.control_cambios'))->toBeTrue();
});

it('al aprobar un cambio de plazo mueve las actividades elegidas en una versión nueva', function () {
    $anterior = $this->e->vigente(Linea::Cronograma);
    $solicitud = $this->e->solicitud(dias: 10);

    $this->servicio->aprobar($solicitud, ($this->aprobacion)(['actividades' => [$this->e->enCurso->id, $this->e->futura->id]]));

    $nueva = $this->e->vigente(Linea::Cronograma);
    $fechas = collect($nueva->contenido['actividades'])->mapWithKeys(fn ($a) => [$a['nombre'] => [$a['inicio'], $a['fin']]])->all();
    expect($nueva->version)->toBe(2)
        ->and($nueva->solicitud_cambio_id)->toBe($solicitud->id)
        ->and($nueva->aprobada_por['nombre'])->toBe($this->e->gerente->name)
        ->and($fechas)->toBe([
            'Análisis' => ['2026-01-01', '2026-01-31'],
            'Desarrollo' => ['2026-02-01', '2026-03-10'], // ya empezó: conserva el inicio
            'Pruebas' => ['2036-03-11', '2036-04-10'],
            'Hito: entrega' => ['2036-03-31', '2036-03-31'],
        ])
        // La planificación cambia igual que la línea base.
        ->and($this->e->futura->fresh()->inicio_planificado->toDateString())->toBe('2036-03-11')
        ->and($this->e->enCurso->fresh()->fin_planificado->toDateString())->toBe('2026-03-10')
        // La versión anterior se conserva con su contenido.
        ->and($anterior->fresh()->vigente)->toBeFalse()
        ->and($anterior->fresh()->contenido)->toBe($anterior->contenido)
        ->and($solicitud->fresh()->estado)->toBe(Estado::Aprobada)
        ->and($solicitud->fresh()->lineas_base_generadas)->toBe([$nueva->id])
        ->and($this->e->vigente(Linea::Costo)->version)->toBe(1);
});

it('al aprobar un cambio de costo suben el presupuesto y el valor planificado de la actividad', function () {
    $solicitud = $this->e->solicitud([Linea::Costo], costo: 150_000);

    $this->servicio->aprobar($solicitud, ($this->aprobacion)(['actividad_costo_id' => $this->e->futura->id, 'categoria' => 'software']));

    $costo = $this->e->vigente(Linea::Costo);
    $cronograma = $this->e->vigente(Linea::Cronograma);
    $partida = PartidaPresupuesto::query()->where('actividad_id', $this->e->futura->id)->sole();
    expect([$costo->version, $cronograma->version])->toBe([2, 2])
        ->and($costo->contenido['total_centavos'])->toBe(1_150_000)
        ->and(array_sum(array_column($cronograma->contenido['actividades'], 'valor_planificado_centavos')))->toBe(1_150_000)
        ->and($costo->contenido['partidas'][1])->toBe(['id' => $partida->id, 'categoria' => 'software', 'descripcion' => 'SC-01 · Integrar las becas', 'monto_centavos' => 150_000, 'es_reserva' => false])
        ->and($this->e->futura->fresh()->valor_planificado_centavos)->toBe(350_000)
        ->and($solicitud->fresh()->lineas_base_generadas)->toHaveCount(2);
});

it('al aprobar un cambio de alcance añade un elemento o cambia el nombre de uno', function () {
    $nuevo = $this->e->solicitud([Linea::Alcance]);
    $this->servicio->aprobar($nuevo, ($this->aprobacion)(['elemento_nombre' => 'Módulo de becas']));
    $otro = SolicitudCambio::factory()->enAnalisis()->create([...$nuevo->only(['proyecto_id', 'impacto']), 'codigo' => 'SC-02', 'lineas_afectadas' => [Linea::Alcance]]);
    $this->servicio->aprobar($otro, ($this->aprobacion)(['elemento_id' => $this->e->elemento->id, 'elemento_nombre' => 'Portal web y móvil']));

    $vigente = $this->e->vigente(Linea::Alcance);
    $creado = ElementoAlcance::query()->where('nombre', 'Módulo de becas')->sole();
    expect($vigente->version)->toBe(3)
        ->and(array_map(fn ($e) => [$e['codigo'], $e['nombre'], $e['tipo']], $vigente->contenido['elementos']))->toBe([['1', 'Portal web y móvil', 'entregable'], ['2', 'Módulo de becas', 'entregable']])
        ->and([$creado->codigo, $creado->nivel, $creado->padre_id])->toBe(['2', 1, null])
        ->and($this->e->elemento->fresh()->nombre)->toBe('Portal web y móvil');
});

it('registra en la bitácora la decisión y cada versión', function () {
    $solicitud = $this->e->solicitud([Linea::Alcance, Linea::Cronograma, Linea::Costo], 5, 100_000);

    $this->servicio->aprobar($solicitud, ($this->aprobacion)([
        'elemento_nombre' => 'Módulo de becas', 'actividades' => [$this->e->futura->id], 'actividad_costo_id' => $this->e->futura->id, 'categoria' => 'personal',
    ]));

    $acciones = RegistroAuditoria::query()->where('proyecto_id', $this->e->proyecto->id)->pluck('accion')->countBy()->all();
    expect($acciones['control.cambio.aprobado'])->toBe(1)
        ->and($acciones['control.linea_base.versionada'])->toBe(3)
        ->and(LineaBase::query()->where('vigente', true)->count())->toBe(3)
        // Los días y el costo se aplican en la misma versión del cronograma.
        ->and($this->e->vigente(Linea::Cronograma)->version)->toBe(2);
});

it('no deja ningún cambio si algo falla a medias', function () {
    $solicitud = $this->e->solicitud([Linea::Costo], costo: 150_000);
    $this->mock(Auditoria::class)->shouldReceive('registrar')->andThrow(new RuntimeException('Bitácora caída'));

    expect(fn () => app(CambiosService::class)->aprobar($solicitud, ($this->aprobacion)(['actividad_costo_id' => $this->e->futura->id, 'categoria' => 'software'])))
        ->toThrow(RuntimeException::class, 'Bitácora caída');

    expect($solicitud->fresh()->estado)->toBe(Estado::EnAnalisis)
        ->and(LineaBase::query()->count())->toBe(3)
        ->and(LineaBase::query()->where('vigente', true)->count())->toBe(3)
        ->and(PartidaPresupuesto::query()->count())->toBe(1)
        ->and($this->e->futura->fresh()->valor_planificado_centavos)->toBe(200_000);
});

it('rechaza una aplicación imposible y señala el campo', function (array $lineas, int $dias, int $costo, Closure $datos, string $campo) {
    $solicitud = $this->e->solicitud($lineas, $dias, $costo);

    expect(($this->errores)(fn () => $this->servicio->aprobar($solicitud, ($this->aprobacion)($datos($this->e)))))->toBe([$campo])
        ->and($solicitud->fresh()->estado)->toBe(Estado::EnAnalisis)
        ->and(LineaBase::query()->where('proyecto_id', $this->e->proyecto->id)->count())->toBe(3)
        ->and(Actividad::query()->where('proyecto_id', $this->e->proyecto->id)->sum('valor_planificado_centavos'))->toBe(1_000_000);
})->with([
    'sin actividades' => [[Linea::Cronograma], 5, 0, fn () => [], 'actividades'],
    'actividad terminada' => [[Linea::Cronograma], 5, 0, fn (Escenario $e) => ['actividades' => [$e->terminada->id]], 'actividades'],
    'actividad de otro proyecto' => [[Linea::Cronograma], 5, 0, fn () => ['actividades' => [(new Escenario)->futura->id]], 'actividades'],
    'fin antes del inicio' => [[Linea::Cronograma], -40, 0, fn (Escenario $e) => ['actividades' => [$e->enCurso->id]], 'actividades'],
    'costo sin actividad' => [[Linea::Costo], 0, 100, fn () => ['categoria' => 'personal'], 'actividad_costo_id'],
    'costo en un hito' => [[Linea::Costo], 0, 100, fn (Escenario $e) => ['categoria' => 'personal', 'actividad_costo_id' => $e->hito->id], 'actividad_costo_id'],
    'valor negativo' => [[Linea::Costo], 0, -200_001, fn (Escenario $e) => ['categoria' => 'personal', 'actividad_costo_id' => $e->futura->id], 'actividad_costo_id'],
    'categoría desconocida' => [[Linea::Costo], 0, 100, fn (Escenario $e) => ['categoria' => 'otra', 'actividad_costo_id' => $e->futura->id], 'categoria'],
    'alcance sin nombre' => [[Linea::Alcance], 0, 0, fn () => [], 'elemento_nombre'],
    'elemento de otro proyecto' => [[Linea::Alcance], 0, 0, fn () => ['elemento_nombre' => 'X', 'elemento_id' => (new Escenario)->elemento->id], 'elemento_id'],
]);
