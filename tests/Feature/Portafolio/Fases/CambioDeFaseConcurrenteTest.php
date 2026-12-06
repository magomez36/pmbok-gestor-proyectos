<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Portafolio\Fases\MotorFases;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Portafolio\Soporte\Fases;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 3: dos cambios de fase sobre la misma situación (dos pestañas, doble envío):
// solo cuenta el primero (FR-022; research D-10).

const MENSAJE_FASE_CAMBIADA = 'La fase del proyecto cambió mientras tanto. Revisa la situación actual antes de volver a intentarlo.';

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $gerente = User::factory()->gerente()->create();
    Auth::login($gerente);
    $this->motor = app(MotorFases::class);
    $this->proyecto = Proyecto::factory()->paraGerente($gerente)->enFase(Fase::Planificacion)->create();
    Fases::completarObligatorios($this->proyecto);
    Fases::completarObligatorios($this->proyecto, Fase::Ejecucion);
    // Las dos pestañas: dos copias del mismo proyecto cargadas antes de cualquier cambio.
    $this->pestana1 = Proyecto::query()->findOrFail($this->proyecto->id);
    $this->pestana2 = Proyecto::query()->findOrFail($this->proyecto->id);
    $this->historial = count($this->proyecto->transiciones);
});

it('solo cuenta el primero de dos avances desde la misma fase', function () {
    $this->motor->avanzar($this->pestana1, Fase::Planificacion, Fases::aprobacion());

    expect(fn () => $this->motor->avanzar($this->pestana2, Fase::Planificacion, Fases::aprobacion()))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toBe(['fase' => [MENSAJE_FASE_CAMBIADA]]));

    $guardado = Proyecto::query()->findOrFail($this->proyecto->id);
    expect($guardado->fase)->toBe(Fase::Ejecucion)
        ->and($guardado->transiciones)->toHaveCount($this->historial + 1)
        ->and(RegistroAuditoria::query()->count())->toBe(1);
});

it('solo cuenta el primero de un avance y un retroceso desde la misma fase', function () {
    $this->motor->avanzar($this->pestana1, Fase::Planificacion, Fases::aprobacion());

    expect(fn () => $this->motor->retroceder($this->pestana2, Fase::Planificacion, 'Replanificar.'))
        ->toThrow(fn (ValidationException $e) => expect($e->errors())->toBe(['fase' => [MENSAJE_FASE_CAMBIADA]]));

    expect(Proyecto::query()->findOrFail($this->proyecto->id)->fase)->toBe(Fase::Ejecucion);
});

it('rechaza un cambio desde una fase que ya no es la actual aunque el objeto en memoria esté al día', function () {
    $this->motor->avanzar($this->pestana1, Fase::Planificacion, Fases::aprobacion());
    $actual = Proyecto::query()->findOrFail($this->proyecto->id);

    // El formulario envió la fase que la persona estaba viendo (Planificación), no la actual (Ejecución).
    expect(fn () => $this->motor->retroceder($actual, Fase::Planificacion, 'Replanificar.'))
        ->toThrow(ValidationException::class);

    expect(Proyecto::query()->findOrFail($this->proyecto->id)->fase)->toBe(Fase::Ejecucion);
});
