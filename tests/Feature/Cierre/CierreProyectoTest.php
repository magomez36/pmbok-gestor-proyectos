<?php

use App\Models\EntregableProducto;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Cierre\AceptacionFormal;
use App\Services\Cierre\CierreProyecto;
use App\Services\Cierre\InformeService;
use App\Services\Cierre\LeccionesCierre;
use App\Services\Cierre\ReglasCierre;
use App\Services\Portafolio\Fases\AprobacionFase;
use App\Services\Portafolio\Fases\MotorFases;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 4; FR-011, FR-012, FR-013; research D-08.

function aprobacionDelCierre(): AprobacionFase
{
    return new AprobacionFase(CarbonImmutable::parse('2027-03-15', 'America/Guayaquil'), 'Rosa Vega', 'Sponsor', 'Cierre aprobado.');
}

/** Deja los tres entregables del Cierre completos con sus actos. */
function prepararCierre(Proyecto $proyecto, array $partes): void
{
    Cierre::terminarTrabajo($partes);
    Cierre::entregableAceptado($proyecto);
    Cierre::leccion($proyecto);
    app(AceptacionFormal::class)->registrar($proyecto, Cierre::aceptacion());
    app(InformeService::class)->guardar($proyecto, ['resumen' => 'Resumen.', 'conclusiones' => 'Conclusiones.', 'comentarios' => [], 'cumplidos' => []]);
    app(InformeService::class)->aprobar($proyecto);
    app(LeccionesCierre::class)->consolidar($proyecto);
}

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto, 'partes' => $this->partes] = Cierre::proyecto($this->gerente);
    $this->cierre = app(CierreProyecto::class);
});

it('cierra el proyecto con el motor de fases y la aprobación del sponsor', function () {
    prepararCierre($this->proyecto, $this->partes);

    expect($this->cierre->pendientes($this->proyecto))->toBeNull();

    $cerrado = $this->cierre->cerrar($this->proyecto, aprobacionDelCierre());

    $transicion = collect($cerrado->transiciones)->last();
    expect($cerrado->estado)->toBe(EstadoProyecto::Cerrado)
        ->and($cerrado->cerrado_en)->not->toBeNull()
        ->and($transicion['tipo'])->toBe('cierre')
        ->and($transicion['aprobacion']['nombre'])->toBe('Rosa Vega')
        ->and($transicion['entregables_completos'])->toBe([Cierre::ACEPTACION, Cierre::INFORME, Cierre::LECCIONES])
        ->and(Ejecucion::cuenta('portafolio.proyecto.cerrado'))->toBe(1);
});

it('explica qué falta y no cierra con entregables pendientes', function () {
    Cierre::leccion($this->proyecto);

    expect($this->cierre->pendientes($this->proyecto))->toBe(
        'Falta: Aceptación formal de todos los entregables (Todavía no hay entregables al cliente: hace falta al menos uno aceptado.); '
        .'Informe final frente a las líneas base (Todavía no hay informe final.); '
        .'Lecciones aprendidas consolidadas (Hay 1 lección sin consolidar.).'
    )->and(Ejecucion::errores(fn () => $this->cierre->cerrar($this->proyecto, aprobacionDelCierre())))->toHaveKey('cierre')
        ->and($this->proyecto->refresh()->estado)->toBe(EstadoProyecto::EnCurso);
});

it('reabre el entregable cuya condición dejó de cumplirse y no cierra', function () {
    prepararCierre($this->proyecto, $this->partes);
    EntregableProducto::factory()->presentado()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Anexo tardío']);

    $errores = Ejecucion::errores(fn () => $this->cierre->cerrar($this->proyecto, aprobacionDelCierre()));

    expect($errores['cierre'][0])->toContain('Hay 1 entregable sin aceptar: Anexo tardío.')
        ->and(Ejecucion::entregableCompleto($this->proyecto, Cierre::ACEPTACION))->toBeFalse()
        ->and(Ejecucion::cuenta('portafolio.entregable.reabierto'))->toBe(1)
        ->and($this->proyecto->refresh()->estaCerrado())->toBeFalse();
});

it('no cierra un proyecto fuera de Cierre, en pausa o ya cerrado', function (Closure $crear, string $mensaje) {
    $proyecto = $crear($this->gerente);

    expect(Ejecucion::errores(fn () => $this->cierre->cerrar($proyecto, aprobacionDelCierre())))->toBe(['cierre' => [$mensaje]]);
})->with([
    'en pausa' => [fn ($g) => Proyecto::factory()->paraGerente($g)->enFase(Fase::Cierre)->enPausa()->create(), ReglasCierre::MENSAJE_PAUSA],
    'cerrado' => [fn ($g) => Proyecto::factory()->paraGerente($g)->cerrado()->create(), ReglasCierre::MENSAJE_CERRADO],
]);

it('muestra en el campo del cierre el rechazo del motor de fases', function () {
    prepararCierre($this->proyecto, $this->partes);
    $this->mock(MotorFases::class, function ($motor) {
        $motor->shouldReceive('impedimentoParaAvanzar')->andReturn(null);
        $motor->shouldReceive('avanzar')->andThrow(ValidationException::withMessages(['fase' => 'Otra persona cambió la fase.']));
    });

    expect(Ejecucion::errores(fn () => app(CierreProyecto::class)->cerrar($this->proyecto, aprobacionDelCierre())))
        ->toBe(['cierre' => ['Otra persona cambió la fase.']]);
});
