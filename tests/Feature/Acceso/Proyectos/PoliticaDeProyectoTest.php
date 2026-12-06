<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Policies\Acceso\PoliticaDeProyecto;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Acceso\Dobles\ProyectoDePrueba;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

final class PoliticaDeProyectoDePrueba extends PoliticaDeProyecto {}

beforeEach(function () {
    Gate::policy(ProyectoDePrueba::class, PoliticaDeProyectoDePrueba::class);

    Route::middleware(['web', 'interno'])->group(function () {
        Route::get('/_prueba/proyectos/{proyecto}', fn (string $proyecto) => Gate::authorize('proyecto.ver', ProyectoDePrueba::query()->findOrFail($proyecto)) ? 'ver' : '');
        Route::post('/_prueba/proyectos/{proyecto}', function (string $proyecto) {
            Gate::authorize('proyecto.gestionar', ProyectoDePrueba::query()->findOrFail($proyecto));

            return 'gestionado';
        });
    });

    $this->gerente = User::factory()->gerente()->create();
    $this->propio = ProyectoDePrueba::query()->create(['nombre' => 'Propio', 'gerente_id' => (string) $this->gerente->getKey()]);
    $this->ajeno = ProyectoDePrueba::query()->create(['nombre' => 'Ajeno', 'gerente_id' => (string) User::factory()->gerente()->create()->getKey()]);
});

it('da en la Policy base y en los Gates los mismos resultados que el servicio', function () {
    $acceso = app(AccesoProyectos::class);
    $superadmin = User::factory()->superadmin()->create();

    foreach ([$this->gerente, $superadmin] as $usuario) {
        foreach ([$this->propio, $this->ajeno] as $proyecto) {
            $pares = [
                ['view', 'proyecto.ver', 'ver'],
                ['update', 'proyecto.gestionar', 'gestionar'],
                ['delete', 'proyecto.gestionar', 'gestionar'],
                ['administrar', 'proyecto.administrar', 'administrar'],
            ];

            foreach ($pares as [$habilidadPolicy, $gate, $metodo]) {
                $esperado = $acceso->{$metodo}($usuario, $proyecto)->allowed();

                expect(Gate::forUser($usuario)->allows($habilidadPolicy, $proyecto))->toBe($esperado)
                    ->and(Gate::forUser($usuario)->allows($gate, $proyecto))->toBe($esperado);
            }
        }
    }
});

it('deja al gerente ver y gestionar su proyecto por HTTP', function () {
    $this->actingAs($this->gerente)->get("/_prueba/proyectos/{$this->propio->getKey()}")->assertOk();
    $this->actingAs($this->gerente)->post("/_prueba/proyectos/{$this->propio->getKey()}")->assertOk()->assertSee('gestionado');
});

it('responde 404 a un gerente con un proyecto ajeno y lo registra', function () {
    $this->actingAs($this->gerente)->get("/_prueba/proyectos/{$this->ajeno->getKey()}")
        ->assertNotFound()
        ->assertDontSee('Ajeno');

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->firstOrFail();
    expect($registro->datos['habilidad'])->toBe('proyecto.ver')
        ->and($registro->datos['codigo'])->toBe(404)
        ->and($registro->elemento_tipo)->toBe('ProyectoDePrueba')
        ->and($registro->elemento_id)->toBe((string) $this->ajeno->getKey());
});

it('responde 403 con el mensaje de solo lectura al Superadmin que intenta gestionar', function () {
    $this->actingAs(User::factory()->superadmin()->create())
        ->post("/_prueba/proyectos/{$this->propio->getKey()}")
        ->assertForbidden()
        ->assertSeeText('Como Superadmin tienes acceso de solo lectura al contenido de los proyectos.');

    expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->firstOrFail()->datos['codigo'])->toBe(403);
});

it('lleva al visitante al inicio de sesión', function () {
    $this->get("/_prueba/proyectos/{$this->propio->getKey()}")->assertRedirect(route('login'));
});
