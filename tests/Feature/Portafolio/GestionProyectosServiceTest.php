<?php

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Portafolio\GestionProyectosService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 1: alta, edición, cambio de gerente y pausa, con auditoría en la misma
// transacción (FR-001 a FR-004, FR-006; research D-13; data-model.md → "Acciones que registra la 003").

beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create(['name' => 'Laura Méndez']);
    $this->ana = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->bruno = User::factory()->gerente()->create(['name' => 'Bruno Díaz']);
    Auth::login($this->superadmin);
    $this->servicio = app(GestionProyectosService::class);
});

function hacerFallarLaBitacora(): void
{
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));
}

/** @return array<string, list<string>> */
function erroresDeProyecto(callable $accion): array
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return $error->errors();
    }

    return [];
}

function datosDeProyecto(User $gerente, array $cambios = []): array
{
    return [
        'codigo' => 'pry-100 ',
        'nombre' => 'Sistema de tutorías',
        'descripcion' => 'Agenda de tutorías entre docentes y estudiantes.',
        'gerente_id' => (string) $gerente->getKey(),
        ...$cambios,
    ];
}

it('crea el proyecto en Inicio y En curso, con el código normalizado y sin historial', function () {
    $this->freezeSecond();

    $proyecto = $this->servicio->crear(datosDeProyecto($this->ana));

    expect($proyecto->codigo)->toBe('PRY-100')
        ->and($proyecto->fase)->toBe(Fase::Inicio)
        ->and($proyecto->estado)->toBe(EstadoProyecto::EnCurso)
        ->and($proyecto->transiciones)->toBe([])
        ->and($proyecto->fase_iniciada_en->equalTo(now()))->toBeTrue()
        ->and($proyecto->gerente_id)->toBe((string) $this->ana->getKey());
});

it('registra el alta con sus valores en la bitácora del proyecto', function () {
    $proyecto = $this->servicio->crear(datosDeProyecto($this->ana));

    $registro = RegistroAuditoria::query()->where('accion', 'portafolio.proyecto.creado')->sole();

    expect($registro->proyecto_id)->toBe($proyecto->id)
        ->and($registro->elemento_tipo)->toBe('Proyecto')
        ->and($registro->elemento_descripcion)->toBe('PRY-100 · Sistema de tutorías')
        ->and(collect($registro->cambios)->pluck('campo')->all())->toEqualCanonicalizing(['codigo', 'nombre', 'descripcion', 'gerente_id', 'estado', 'fase'])
        ->and($registro->datos['gerente'])->toBe('Ana Torres');
});

it('no crea el proyecto si la bitácora falla', function () {
    hacerFallarLaBitacora();

    expect(fn () => $this->servicio->crear(datosDeProyecto($this->ana)))->toThrow(RuntimeException::class)
        ->and(Proyecto::query()->count())->toBe(0);
});

it('rechaza un gerente que no es un gerente de proyecto activo', function (string $caso) {
    $usuario = match ($caso) {
        'desactivado' => User::factory()->gerente()->desactivado()->create(),
        'superadmin' => $this->superadmin,
        'inexistente' => null,
    };

    $errores = erroresDeProyecto(fn () => $this->servicio->crear(datosDeProyecto($this->ana, ['gerente_id' => $usuario?->getKey() ?? '0123456789abcdef01234567'])));

    expect($errores)->toBe(['gerente_id' => ['Elige un gerente de proyecto activo.']])
        ->and(Proyecto::query()->count())->toBe(0);
})->with(['desactivado', 'superadmin', 'inexistente']);

it('rechaza un código repetido aunque cambien las mayúsculas', function () {
    $this->servicio->crear(datosDeProyecto($this->ana));

    expect(erroresDeProyecto(fn () => $this->servicio->crear(datosDeProyecto($this->bruno, ['codigo' => 'Pry-100']))))
        ->toBe(['codigo' => ['Ya existe un proyecto con el código PRY-100.']]);
});

it('registra por separado la edición, el cambio de gerente y la pausa', function () {
    $proyecto = $this->servicio->crear(datosDeProyecto($this->ana));

    $this->servicio->actualizar($proyecto, [
        'nombre' => 'Sistema de tutorías académicas',
        'descripcion' => 'Agenda de tutorías.',
        'gerente_id' => (string) $this->bruno->getKey(),
        'estado' => 'en_pausa',
    ]);

    $proyecto->refresh();
    $registros = RegistroAuditoria::query()->where('accion', '!=', 'portafolio.proyecto.creado')->get()->keyBy('accion');

    expect($proyecto->nombre)->toBe('Sistema de tutorías académicas')
        ->and($proyecto->gerente_id)->toBe((string) $this->bruno->getKey())
        ->and($proyecto->estado)->toBe(EstadoProyecto::EnPausa)
        ->and($registros->keys()->all())->toEqualCanonicalizing(['portafolio.proyecto.editado', 'portafolio.proyecto.gerente_cambiado', 'portafolio.proyecto.pausado'])
        ->and(collect($registros['portafolio.proyecto.editado']->cambios)->pluck('campo')->all())->toEqualCanonicalizing(['nombre', 'descripcion'])
        ->and($registros['portafolio.proyecto.gerente_cambiado']->cambios)->toBe([['campo' => 'gerente_id', 'anterior' => (string) $this->ana->getKey(), 'nuevo' => (string) $this->bruno->getKey()]])
        ->and($registros['portafolio.proyecto.gerente_cambiado']->datos)->toBe(['gerente_anterior' => 'Ana Torres', 'gerente_nuevo' => 'Bruno Díaz'])
        ->and($registros['portafolio.proyecto.pausado']->cambios)->toBe([['campo' => 'estado', 'anterior' => 'en_curso', 'nuevo' => 'en_pausa']])
        ->and($registros->every(fn ($r) => $r->proyecto_id === $proyecto->id))->toBeTrue();
});

it('registra la reanudación de un proyecto en pausa', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->enPausa()->create();

    $this->servicio->actualizar($proyecto, ['nombre' => $proyecto->nombre, 'descripcion' => $proyecto->descripcion, 'gerente_id' => $proyecto->gerente_id, 'estado' => 'en_curso']);

    expect($proyecto->refresh()->estado)->toBe(EstadoProyecto::EnCurso)
        ->and(RegistroAuditoria::query()->pluck('accion')->all())->toBe(['portafolio.proyecto.reanudado']);
});

it('no registra nada si no cambia nada', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->create();

    $this->servicio->actualizar($proyecto, ['nombre' => $proyecto->nombre, 'descripcion' => $proyecto->descripcion, 'gerente_id' => $proyecto->gerente_id, 'estado' => 'en_curso']);

    expect(RegistroAuditoria::query()->count())->toBe(0);
});

it('no aplica la edición si la bitácora falla', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->create(['nombre' => 'Original']);
    hacerFallarLaBitacora();

    expect(fn () => $this->servicio->actualizar($proyecto, ['nombre' => 'Cambiado', 'descripcion' => null, 'gerente_id' => (string) $this->bruno->getKey(), 'estado' => 'en_pausa']))
        ->toThrow(RuntimeException::class);

    $guardado = Proyecto::query()->findOrFail($proyecto->id);
    expect($guardado->nombre)->toBe('Original')
        ->and($guardado->gerente_id)->toBe((string) $this->ana->getKey())
        ->and($guardado->estado)->toBe(EstadoProyecto::EnCurso);
});

it('no edita un proyecto cerrado', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->cerrado()->create(['nombre' => 'Original']);

    expect(erroresDeProyecto(fn () => $this->servicio->actualizar($proyecto, ['nombre' => 'Cambiado', 'descripcion' => null, 'gerente_id' => $proyecto->gerente_id, 'estado' => 'en_curso'])))
        ->toBe(['estado' => ['El proyecto está cerrado: ya no admite cambios.']])
        ->and(Proyecto::query()->findOrFail($proyecto->id)->nombre)->toBe('Original');
});

it('mantiene al gerente desactivado si no se cambia, pero no deja asignarlo de nuevo', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->ana)->create();
    $this->ana->update(['activo' => false]);

    $this->servicio->actualizar($proyecto, ['nombre' => 'Otro nombre', 'descripcion' => null, 'gerente_id' => $proyecto->gerente_id, 'estado' => 'en_curso']);

    expect($proyecto->refresh()->nombre)->toBe('Otro nombre')
        ->and($proyecto->gerente_id)->toBe((string) $this->ana->getKey());

    $otro = Proyecto::factory()->paraGerente($this->bruno)->create();
    expect(erroresDeProyecto(fn () => $this->servicio->actualizar($otro, ['nombre' => $otro->nombre, 'descripcion' => null, 'gerente_id' => (string) $this->ana->getKey(), 'estado' => 'en_curso'])))
        ->toBe(['gerente_id' => ['Elige un gerente de proyecto activo.']]);
});

it('ofrece como gerentes solo a los gerentes de proyecto activos, por nombre', function () {
    User::factory()->gerente()->desactivado()->create(['name' => 'Carla Inactiva']);

    expect($this->servicio->gerentesDisponibles())->toBe([
        (string) $this->ana->getKey() => 'Ana Torres',
        (string) $this->bruno->getKey() => 'Bruno Díaz',
    ]);
});

it('no reabre un proyecto que su gerente cerró mientras el Superadmin lo editaba', function () {
    $proyecto = Proyecto::factory()->create();
    $copiaVieja = Proyecto::query()->findOrFail($proyecto->id);
    $proyecto->forceFill(['estado' => EstadoProyecto::Cerrado, 'fase' => Fase::Cierre, 'cerrado_en' => now()])->save();

    expect(fn () => app(GestionProyectosService::class)->actualizar($copiaVieja, [
        'nombre' => 'Otro nombre', 'gerente_id' => $copiaVieja->gerente_id, 'estado' => 'en_pausa',
    ]))->toThrow(ValidationException::class);

    expect($proyecto->fresh()->estado)->toBe(EstadoProyecto::Cerrado)
        ->and($proyecto->fresh()->nombre)->not->toBe('Otro nombre');
});
