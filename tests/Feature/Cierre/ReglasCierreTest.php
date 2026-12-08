<?php

use App\Models\Enums\Fase;
use App\Models\InformeCierre;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cierre\ReglasCierre;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, FR-001, FR-002 y FR-003; research D-04, D-06.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    $this->reglas = app(ReglasCierre::class);
});

it('solo deja preparar el cierre en la fase de Cierre con el proyecto en curso', function (Fase $fase, bool $puede) {
    $proyecto = Proyecto::factory()->enFase($fase)->create();

    expect($this->reglas->impedimento($proyecto) === null)->toBe($puede);
})->with([
    'Inicio' => [Fase::Inicio, false],
    'Planificación' => [Fase::Planificacion, false],
    'Ejecución' => [Fase::Ejecucion, false],
    'Seguimiento y control' => [Fase::SeguimientoControl, false],
    'Cierre' => [Fase::Cierre, true],
]);

it('explica por qué no se puede cambiar el cierre', function () {
    expect($this->reglas->impedimento(Proyecto::factory()->enFase(Fase::Ejecucion)->create()))
        ->toBe('El proyecto está en la fase de Ejecución: el cierre se prepara en la fase de Cierre.')
        ->and($this->reglas->impedimento(Proyecto::factory()->enFase(Fase::Cierre)->enPausa()->create()))
        ->toBe(ReglasCierre::MENSAJE_PAUSA)
        ->and($this->reglas->impedimento(Proyecto::factory()->cerrado()->create()))
        ->toBe(ReglasCierre::MENSAJE_CERRADO);
});

it('relee el proyecto dentro de la transacción y avisa en el campo cierre', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Cierre)->create();
    Proyecto::query()->whereKey($proyecto->id)->update(['estado' => 'en_pausa']);

    $errores = Ejecucion::errores(fn () => $this->reglas->cambiar($proyecto->id, fn () => null));

    expect($errores)->toBe(['cierre' => [ReglasCierre::MENSAJE_PAUSA]]);
});

it('deshace el cambio si la bitácora no puede escribirse', function () {
    ['proyecto' => $proyecto] = Cierre::proyecto($this->gerente);
    Ejecucion::hacerFallarLaBitacora();

    expect(fn () => $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) {
        InformeCierre::factory()->create(['proyecto_id' => $proyecto->id]);
        app(App\Services\Acceso\Auditoria\Auditoria::class)->registrar('cierre.prueba', 'Prueba');
    }))->toThrow(RuntimeException::class);

    expect(InformeCierre::query()->count())->toBe(0);
});

it('reabre al terminar el cambio los entregables cuya condición ya no se cumple', function () {
    ['proyecto' => $proyecto] = Cierre::proyecto($this->gerente);
    Cierre::marcarCompleto($proyecto, Cierre::LECCIONES);

    $this->reglas->cambiar($proyecto->id, fn () => null);

    expect(Ejecucion::entregableCompleto($proyecto, Cierre::LECCIONES))->toBeFalse();
});

it('lanza el error de validación del campo indicado, y nada sin motivo', function () {
    expect(Ejecucion::errores(fn () => $this->reglas->exigir('No se puede.', 'informe')))->toBe(['informe' => ['No se puede.']])
        ->and(Ejecucion::errores(fn () => $this->reglas->exigir(null)))->toBe([]);
});
