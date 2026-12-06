<?php

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Portafolio\Fases\EntregablesDeFase;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 5: el gerente completa y reabre los entregables manuales (FR-015; research D-04;
// contracts/motor-fases.md → "EntregablesDeFase").

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    Auth::login($this->gerente);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->manual = DefinicionEntregable::factory()->manual()->create(['nombre' => 'Reunión de arranque']);
    $this->entregables = app(EntregablesDeFase::class);
});

/** @return array<string, list<string>> */
function erroresDeEntregable(callable $accion): array
{
    try {
        $accion();
    } catch (ValidationException $error) {
        return $error->errors();
    }

    return [];
}

it('completa un entregable manual con el comentario y lo registra en su propia transacción', function () {
    $registro = $this->entregables->completarManual($this->proyecto, $this->manual->clave, 'Reunión celebrada el lunes con todo el equipo.');

    expect($registro->completado)->toBeTrue()
        ->and($registro->comentario)->toBe('Reunión celebrada el lunes con todo el equipo.')
        ->and($registro->completado_por['nombre'])->toBe('Ana Torres')
        ->and(RegistroAuditoria::query()->sole()->accion)->toBe('portafolio.entregable.completado');
});

it('reabre un entregable manual con el motivo', function () {
    $this->entregables->completarManual($this->proyecto, $this->manual->clave, 'Reunión celebrada.');

    $registro = $this->entregables->reabrirManual($this->proyecto, $this->manual->clave, 'Faltó el área financiera: hay que repetirla.');

    expect($registro->completado)->toBeFalse()
        ->and($registro->motivo_reapertura)->toBe('Faltó el área financiera: hay que repetirla.')
        ->and(RegistroAuditoria::query()->orderBy('ocurrido_en')->pluck('accion')->all())->toBe(['portafolio.entregable.completado', 'portafolio.entregable.reabierto']);
});

it('no deja marcar a mano un entregable automático', function () {
    $automatico = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

    expect(erroresDeEntregable(fn () => $this->entregables->completarManual($this->proyecto, $automatico->clave, 'Hecho.')))
        ->toBe(['entregable' => ["Este entregable se completa automáticamente cuando se cumple: {$automatico->descripcion}"]])
        ->and(erroresDeEntregable(fn () => $this->entregables->reabrirManual($this->proyecto, $automatico->clave, 'Motivo.')))
        ->toBe(['entregable' => ["Este entregable se completa automáticamente cuando se cumple: {$automatico->descripcion}"]])
        ->and(EntregableProyecto::query()->count())->toBe(0);
});

it('rechaza entregables inactivos o inexistentes, proyectos cerrados y estados que no cambian', function (string $caso, string $mensaje) {
    $clave = $this->manual->clave;
    $proyecto = $this->proyecto;

    $accion = match ($caso) {
        'inactivo' => function () use ($proyecto) {
            $inactivo = DefinicionEntregable::factory()->manual()->inactivo()->create();

            return $this->entregables->completarManual($proyecto, $inactivo->clave, 'Hecho.');
        },
        'inexistente' => fn () => $this->entregables->completarManual($proyecto, 'personalizado.no_existe', 'Hecho.'),
        'cerrado' => fn () => $this->entregables->completarManual(Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create(), $clave, 'Hecho.'),
        'ya completo' => function () use ($proyecto, $clave) {
            $this->entregables->completarManual($proyecto, $clave, 'Hecho.');

            return $this->entregables->completarManual($proyecto, $clave, 'Otra vez.');
        },
        'no completo' => fn () => $this->entregables->reabrirManual($proyecto, $clave, 'Motivo.'),
        'de otra fase' => fn () => $this->entregables->completarManual($proyecto, DefinicionEntregable::factory()->manual()->deFase(Fase::Planificacion)->create()->clave, 'Hecho.'),
    };

    expect(erroresDeEntregable($accion))->toBe(['entregable' => [$mensaje]]);
})->with([
    ['inactivo', 'Este entregable está desactivado.'],
    ['inexistente', 'Este entregable no existe.'],
    ['cerrado', 'El proyecto está cerrado: ya no admite cambios.'],
    ['ya completo', 'Este entregable ya está completo.'],
    ['no completo', 'Este entregable no está completo.'],
    ['de otra fase', 'Este entregable es de la fase Planificación: solo se marcan a mano los de la fase actual.'],
]);

it('exige el comentario o el motivo', function () {
    expect(erroresDeEntregable(fn () => $this->entregables->completarManual($this->proyecto, $this->manual->clave, '   ')))
        ->toBe(['comentario' => ['Escribe un comentario.']]);
});

it('no completa el entregable si la bitácora falla', function () {
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    expect(fn () => $this->entregables->completarManual($this->proyecto, $this->manual->clave, 'Hecho.'))->toThrow(RuntimeException::class)
        ->and(EntregableProyecto::query()->count())->toBe(0);
});
