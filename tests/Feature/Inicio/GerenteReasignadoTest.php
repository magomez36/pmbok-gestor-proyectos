<?php

use App\Models\ActaConstitucion;
use App\Models\Enums\EstadoActa;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Portafolio\GestionProyectosService;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Support\Facades\Auth;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004 (T048; caso límite "Gerente reasignado"; FR-016, FR-021): el gerente nuevo continúa con el acta y
// los interesados; el anterior pierde el acceso; la bitácora conserva quién hizo cada cambio.

it('el gerente nuevo continúa con el acta y los interesados, y el anterior recibe 404', function () {
    $this->seed(CatalogoInicialSeeder::class);
    $anterior = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $nuevo = User::factory()->gerente()->create(['name' => 'Luis Paz']);
    $superadmin = User::factory()->superadmin()->create();
    $proyecto = Proyecto::factory()->paraGerente($anterior)->create();

    $this->actingAs($anterior)->post(route('inicio.acta.store', $proyecto), Inicio::formularioDeActa())->assertSessionHasNoErrors();
    $this->post(route('inicio.interesados.store', $proyecto), Inicio::formularioDeInteresado())->assertSessionHasNoErrors();

    Auth::login($superadmin);
    app(GestionProyectosService::class)->actualizar($proyecto->fresh(), ['nombre' => $proyecto->nombre, 'descripcion' => $proyecto->descripcion, 'gerente_id' => (string) $nuevo->getKey(), 'estado' => 'en_curso']);
    $proyecto = $proyecto->fresh();
    $interesado = Interesado::query()->sole();

    $this->actingAs($anterior)->get(route('inicio.acta.show', $proyecto))->assertNotFound();
    $this->actingAs($anterior)->get(route('inicio.interesados.show', [$proyecto, $interesado->id]))->assertNotFound();

    $this->actingAs($nuevo)->post(route('inicio.acta.aprobacion.store', $proyecto), ['fecha_aprobacion' => '2026-11-30', 'comentario' => 'Comité.'])
        ->assertSessionHasNoErrors();
    $this->put(route('inicio.interesados.update', [$proyecto, $interesado->id]), Inicio::formularioDeInteresado(['poder' => '2']))
        ->assertSessionHasNoErrors();

    expect(Inicio::actaEnBruto(ActaConstitucion::query()->sole())['estado'])->toBe(EstadoActa::Aprobada->value)
        ->and(Inicio::registro('inicio.acta.creada')->actor_nombre)->toBe('Ana Torres')
        ->and(Inicio::registro('inicio.interesado.creado')->actor_nombre)->toBe('Ana Torres')
        ->and(Inicio::registro('inicio.acta.aprobada')->actor_nombre)->toBe('Luis Paz')
        ->and(Inicio::registro('inicio.interesado.editado')->actor_nombre)->toBe('Luis Paz');
});
