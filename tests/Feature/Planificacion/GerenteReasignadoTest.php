<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Planificacion\EquipoService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, casos límite "Gerente reasignado": el nuevo gerente continúa y la bitácora conserva quién hizo cada cambio.

it('el gerente nuevo continúa la planificación y el anterior ya no la ve', function () {
    $this->seed(CatalogoInicialSeeder::class);
    $anterior = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $nuevo = User::factory()->gerente()->create(['name' => 'Carlos Ruiz']);
    $proyecto = Proyecto::factory()->paraGerente($anterior)->enFase(Fase::Planificacion)->create();

    Auth::login($anterior);
    app(EquipoService::class)->crear($proyecto, Planificacion::datosDeMiembro(['nombre' => 'Uno']));
    $proyecto->forceFill(['gerente_id' => (string) $nuevo->getKey()])->save();

    Auth::login($nuevo);
    app(EquipoService::class)->crear($proyecto->fresh(), Planificacion::datosDeMiembro(['nombre' => 'Dos']));

    $this->actingAs($nuevo)->get(route('planificacion.equipo.index', $proyecto))->assertOk()->assertSeeText('Uno')->assertSeeText('Dos');
    $this->actingAs($anterior)->get(route('planificacion.equipo.index', $proyecto))->assertNotFound();

    $actores = RegistroAuditoria::query()->where('accion', 'planificacion.miembro.creado')->orderBy('ocurrido_en')->pluck('actor_nombre')->all();
    expect($actores)->toBe(['Ana Torres', 'Carlos Ruiz']);
});
