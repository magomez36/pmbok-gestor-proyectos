<?php

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use App\Services\Portafolio\Fases\ReferenciaEntregable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 3: API de entregables automáticos para las specs 004 a 009 (FR-015;
// contracts/motor-fases.md → "EntregablesDeFase"; research D-04, D-11, D-13).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->entregables = app(EntregablesDeFase::class);
    Auth::login($this->gerente);
});

it('completa un entregable automático con su actor, comentario y referencia, y lo registra', function () {
    $this->freezeSecond();

    $registro = $this->entregables->completar($this->proyecto, 'inicio.acta_constitucion', 'Acta aprobada por el sponsor.',
        new ReferenciaEntregable('Acta de constitución', 'acta-1', 'Aprobada por Rosa Vega'));

    $guardado = EntregableProyecto::query()->where('proyecto_id', $this->proyecto->id)->sole();
    expect($guardado->is($registro))->toBeTrue()
        ->and($guardado->clave)->toBe('inicio.acta_constitucion')
        ->and($guardado->fase)->toBe(Fase::Inicio)
        ->and($guardado->completado)->toBeTrue()
        ->and($guardado->completado_en->equalTo(now()))->toBeTrue()
        ->and($guardado->completado_por)->toBe(['id' => (string) $this->gerente->getKey(), 'nombre' => 'Ana Torres'])
        ->and($guardado->comentario)->toBe('Acta aprobada por el sponsor.')
        ->and($guardado->referencia)->toBe(['tipo' => 'Acta de constitución', 'id' => 'acta-1', 'descripcion' => 'Aprobada por Rosa Vega']);

    $auditoria = RegistroAuditoria::query()->sole();
    expect($auditoria->accion)->toBe('portafolio.entregable.completado')
        ->and($auditoria->proyecto_id)->toBe($this->proyecto->id)
        ->and($auditoria->elemento_tipo)->toBe('Entregable de fase')
        ->and($auditoria->elemento_descripcion)->toBe('Acta de constitución aprobada por el sponsor · PRY-100')
        ->and($auditoria->cambios)->toBe([['campo' => 'completado', 'anterior' => false, 'nuevo' => true]]);
});

it('es idempotente: completar de nuevo actualiza el comentario sin registrar otra vez', function () {
    $this->entregables->completar($this->proyecto, 'inicio.registro_interesados', 'Hay 1 interesado.');
    $this->entregables->completar($this->proyecto, 'inicio.registro_interesados', 'Hay 2 interesados.');

    expect(EntregableProyecto::query()->sole()->comentario)->toBe('Hay 2 interesados.')
        ->and(RegistroAuditoria::query()->count())->toBe(1);
});

it('reabre un entregable completo con su motivo y lo registra; reabrir uno pendiente no hace nada', function () {
    $this->entregables->completar($this->proyecto, 'inicio.registro_interesados', 'Hay 1 interesado.');

    $this->entregables->reabrir($this->proyecto, 'inicio.registro_interesados', 'Ya no queda ningún interesado.');
    $this->entregables->reabrir($this->proyecto, 'inicio.registro_interesados', 'Otra vez.');
    $this->entregables->reabrir($this->proyecto, 'inicio.acta_constitucion', 'Nunca estuvo completo.');

    $registro = EntregableProyecto::query()->sole();
    expect($registro->completado)->toBeFalse()
        ->and($registro->completado_en)->toBeNull()
        ->and($registro->motivo_reapertura)->toBe('Ya no queda ningún interesado.')
        ->and($registro->reabierto_por['nombre'])->toBe('Ana Torres')
        ->and(RegistroAuditoria::query()->orderBy('ocurrido_en')->pluck('accion')->all())->toBe(['portafolio.entregable.completado', 'portafolio.entregable.reabierto']);
});

it('rechaza claves inexistentes, entregables manuales y proyectos cerrados', function (string $caso) {
    $clave = 'inicio.acta_constitucion';
    $proyecto = $this->proyecto;

    match ($caso) {
        'clave inexistente' => $clave = 'inicio.no_existe',
        'manual' => $clave = DefinicionEntregable::factory()->manual()->create()->clave,
        'cerrado' => $proyecto = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create(),
    };

    expect(fn () => $this->entregables->completar($proyecto, $clave, 'Comentario.'))->toThrow(LogicException::class)
        ->and(fn () => $this->entregables->reabrir($proyecto, $clave, 'Motivo.'))->toThrow(LogicException::class)
        ->and(EntregableProyecto::query()->count())->toBe(0);
})->with(['clave inexistente', 'manual', 'cerrado']);

it('usa "Sistema" como actor cuando no hay sesión', function () {
    Auth::logout();

    $registro = $this->entregables->completar($this->proyecto, 'inicio.acta_constitucion', 'Completado por un proceso.');

    expect($registro->completado_por)->toBe(['id' => null, 'nombre' => 'Sistema']);
});

it('no abre transacción: participa en la de quien llama y se deshace con ella', function () {
    expect(fn () => DB::connection('mongodb')->transaction(function () {
        $this->entregables->completar($this->proyecto, 'inicio.acta_constitucion', 'Acta aprobada.');
        throw new RuntimeException('Falla el resto de la operación de la spec');
    }))->toThrow(RuntimeException::class);

    expect(EntregableProyecto::query()->count())->toBe(0)
        ->and(RegistroAuditoria::query()->count())->toBe(0);
});

it('permite completar un entregable de otra fase', function () {
    $this->entregables->completar($this->proyecto, 'planificacion.alcance', 'EDT aprobada.');

    expect(EntregableProyecto::query()->sole()->fase)->toBe(Fase::Planificacion);
});
