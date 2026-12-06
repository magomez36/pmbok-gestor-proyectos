<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    View::addNamespace('pruebas', base_path('tests/Feature/Acceso/Vistas'));
    Gate::define('prueba.prohibida', fn (User $usuario) => Response::deny('No puedes hacer esto en la prueba.'));
    Gate::define('prueba.oculta', fn (User $usuario) => Response::denyAsNotFound());

    Route::middleware(['web', 'interno'])->group(function () {
        Route::get('/_prueba/prohibida', fn () => Gate::authorize('prueba.prohibida'));
        Route::get('/_prueba/oculta', fn () => Gate::authorize('prueba.oculta'));
        Route::get('/_prueba/middleware-can', fn () => 'nunca')->middleware('can:prueba.prohibida');
        Route::get('/_prueba/vista-con-can', fn () => view('pruebas::vista-con-can'));
        Route::get('/_prueba/excepcion-directa', fn () => throw new AuthorizationException);
    });
});

it('registra una denegación 403 con la habilidad, la ruta, el método y el código', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->get('/_prueba/prohibida')
        ->assertForbidden()
        ->assertSeeText('Acceso denegado')
        ->assertSeeText('No puedes hacer esto en la prueba.');

    $registro = RegistroAuditoria::query()->where('accion', 'acceso.denegado')->firstOrFail();
    expect($registro->descripcion_accion)->toBe('Acceso denegado')
        ->and($registro->actor_id)->toBe((string) $usuario->getKey())
        ->and($registro->datos)->toBe([
            'habilidad' => 'prueba.prohibida',
            'ruta' => '_prueba/prohibida',
            'metodo' => 'GET',
            'codigo' => 403,
        ]);
});

it('registra una denegación como 404 sin revelar el recurso', function () {
    $this->actingAs(User::factory()->create())->get('/_prueba/oculta')
        ->assertNotFound()
        ->assertSeeText('Página no encontrada');

    expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->firstOrFail()->datos['codigo'])->toBe(404);
});

it('registra las denegaciones del middleware can', function () {
    $this->actingAs(User::factory()->create())->get('/_prueba/middleware-can')->assertForbidden();

    expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->firstOrFail()->datos['habilidad'])->toBe('prueba.prohibida');
});

it('no registra las comprobaciones @can de las vistas, que no son intentos de acceso', function () {
    $this->actingAs(User::factory()->create())->get('/_prueba/vista-con-can')->assertOk()->assertSee('sin permiso');

    expect(RegistroAuditoria::query()->count())->toBe(0);
});

it('registra una denegación sin habilidad conocida', function () {
    $this->actingAs(User::factory()->create())->get('/_prueba/excepcion-directa')
        ->assertForbidden()
        ->assertSeeText('No tienes permiso para realizar esta acción.');

    expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->firstOrFail()->datos['habilidad'])->toBeNull();
});

it('responde igual aunque no pueda registrar la denegación, y deja el error en el log', function () {
    Log::spy();
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    $this->actingAs(User::factory()->create())->get('/_prueba/prohibida')->assertForbidden();

    Log::shouldHaveReceived('error')->once();
});

it('muestra la página 404 en español para rutas inexistentes', function () {
    $this->get('/no-existe-esta-pagina')->assertNotFound()->assertSeeText('Página no encontrada')->assertSee('lang="es"', false);
});

it('explica en español que la sesión caducó (419)', function () {
    Route::middleware('web')->get('/_prueba/caducada', fn () => abort(419));

    $this->get('/_prueba/caducada')->assertStatus(419)
        ->assertSeeText('Tu sesión ha caducado')
        ->assertSee(route('login'), false);
});

it('explica en español un error interno sin detalles técnicos y que se puede reintentar (500)', function () {
    config(['app.debug' => false]);
    Route::middleware('web')->get('/_prueba/fallo', fn () => throw new RuntimeException('MongoDB no responde'));

    $this->get('/_prueba/fallo')->assertStatus(500)
        ->assertSeeText('No hemos podido completar la acción')
        ->assertSeeText('inténtalo de nuevo')
        ->assertDontSee('MongoDB no responde')
        ->assertSee('lang="es"', false);
});

it('pinta la página 500 aunque la base de datos no responda con una sesión abierta', function () {
    config(['app.debug' => false]);
    $usuario = User::factory()->create();
    Route::middleware('web')->get('/_prueba/fallo', fn () => throw new RuntimeException('MongoDB no responde'));
    // Cualquier lectura de un usuario desde la base de datos falla, como con MongoDB caído.
    User::retrieved(fn () => throw new RuntimeException('MongoDB no responde'));

    $this->withSession([Auth::guard('web')->getName() => $usuario->getKey()])
        ->get('/_prueba/fallo')->assertStatus(500)
        ->assertSeeText('No hemos podido completar la acción')
        ->assertDontSee('MongoDB no responde');
});
