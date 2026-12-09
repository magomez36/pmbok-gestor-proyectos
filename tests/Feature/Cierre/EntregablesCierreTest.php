<?php

use App\Models\EntregableProducto;
use App\Models\EntregableProyecto;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\InformeCierre;
use App\Models\LeccionAprendida;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudCambio;
use App\Models\User;
use App\Services\Cierre\CondicionesCierre;
use App\Services\Cierre\EntregablesCierre;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, FR-003, FR-004 y FR-012; data-model.md → Entregables del Cierre; research D-04.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    Auth::login($this->gerente);
    ['proyecto' => $this->proyecto] = Cierre::proyecto($this->gerente);
    $this->condiciones = app(CondicionesCierre::class);
});

it('exige al menos un entregable al cliente para la aceptación formal', function () {
    expect($this->condiciones->aceptacion($this->proyecto)['motivo'])
        ->toBe('Todavía no hay entregables al cliente: hace falta al menos uno aceptado.');
});

it('lista los entregables sin aceptar y las solicitudes pendientes', function () {
    Cierre::entregableAceptado($this->proyecto);
    EntregableProducto::factory()->presentado()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Manual de usuario']);
    SolicitudCambio::factory()->enAnalisis()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'SC-07']);
    SolicitudCambio::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'SC-08']);
    SolicitudCambio::factory()->rechazada()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'SC-09']);

    $aceptacion = $this->condiciones->aceptacion($this->proyecto);

    expect($aceptacion['motivo'])->toBe('Hay 1 entregable sin aceptar: Manual de usuario. Hay 2 solicitudes de cambio pendientes: SC-07, SC-08.')
        ->and($aceptacion['sinAceptar']->pluck('nombre')->all())->toBe(['Manual de usuario'])
        ->and($aceptacion['solicitudes']->pluck('codigo')->all())->toBe(['SC-07', 'SC-08'])
        ->and($aceptacion['entregables'])->toHaveCount(2);
});

it('cumple la aceptación con todos los entregables aceptados y sin solicitudes pendientes', function () {
    Cierre::entregableAceptado($this->proyecto);
    SolicitudCambio::factory()->aprobada()->create(['proyecto_id' => $this->proyecto->id]);

    expect($this->condiciones->aceptacion($this->proyecto)['motivo'])->toBeNull();
});

it('evalúa el informe y las lecciones con sus motivos', function () {
    expect($this->condiciones->motivos($this->proyecto))->toBe([
        Cierre::ACEPTACION => 'Todavía no hay entregables al cliente: hace falta al menos uno aceptado.',
        Cierre::INFORME => 'Todavía no hay informe final.',
        Cierre::LECCIONES => 'Todavía no hay lecciones aprendidas.',
    ]);

    InformeCierre::factory()->create(['proyecto_id' => $this->proyecto->id]);
    Cierre::leccion($this->proyecto);
    Cierre::leccion($this->proyecto, ['consolidada' => true]);
    Cierre::leccion($this->proyecto);

    expect($this->condiciones->motivos($this->proyecto))->toMatchArray([
        Cierre::INFORME => 'El informe final no está aprobado.',
        Cierre::LECCIONES => 'Hay 2 lecciones sin consolidar.',
    ]);

    InformeCierre::query()->update(['aprobado_en' => now()]);
    LeccionAprendida::query()->update(['consolidada' => true]);

    expect($this->condiciones->motivos($this->proyecto))->toMatchArray([Cierre::INFORME => null, Cierre::LECCIONES => null]);
});

it('solo reabre: nunca completa por su cuenta', function () {
    Cierre::entregableAceptado($this->proyecto);
    Cierre::leccion($this->proyecto, ['consolidada' => true]);

    app(EntregablesCierre::class)->sincronizar($this->proyecto);

    expect(Ejecucion::entregableCompleto($this->proyecto, Cierre::ACEPTACION))->toBeFalse()
        ->and(Ejecucion::entregableCompleto($this->proyecto, Cierre::LECCIONES))->toBeFalse();
});

it('reabre con el motivo el entregable cuya condición dejó de cumplirse, una sola vez', function () {
    Cierre::entregableAceptado($this->proyecto);
    Cierre::marcarCompleto($this->proyecto, Cierre::ACEPTACION);
    Cierre::marcarCompleto($this->proyecto, Cierre::INFORME);
    SolicitudCambio::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'SC-10', 'estado' => EstadoSolicitudCambio::Registrada]);

    $sincronizar = app(EntregablesCierre::class);
    $sincronizar->sincronizar($this->proyecto);
    $sincronizar->sincronizar($this->proyecto);

    $registro = EntregableProyecto::query()->where('clave', Cierre::ACEPTACION)->sole();
    expect($registro->completado)->toBeFalse()
        ->and($registro->motivo_reapertura)->toBe('Hay 1 solicitud de cambio pendiente: SC-10.')
        ->and(Ejecucion::entregableCompleto($this->proyecto, Cierre::INFORME))->toBeFalse()
        ->and(RegistroAuditoria::query()->where('accion', 'portafolio.entregable.reabierto')->count())->toBe(2);
});
