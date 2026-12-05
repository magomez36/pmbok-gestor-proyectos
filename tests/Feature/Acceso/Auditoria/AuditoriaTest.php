<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

afterEach(fn () => CarbonImmutable::setTestNow());

function auditoria(): Auditoria
{
    return app(Auditoria::class);
}

it('registra todos los campos de una entrada con el usuario autenticado como actor', function () {
    CarbonImmutable::setTestNow('2026-12-05 15:00:00');
    $actor = User::factory()->superadmin()->create(['name' => 'Laura Méndez', 'email' => 'pmo@pmbok.local']);
    $this->actingAs($actor);

    $registro = auditoria()->registrar(
        'acceso.usuario.rol_cambiado',
        'Cambio de rol',
        new ElementoAuditado('Usuario', 'u1', 'Ana <ana@pmbok.local>'),
        [new Cambio('rol', 'administrador', 'superadmin')],
        ['origen' => 'prueba'],
        proyectoId: 'p1',
    );

    $guardado = RegistroAuditoria::query()->findOrFail($registro->getKey());

    expect($guardado->ocurrido_en->toIso8601ZuluString())->toBe('2026-12-05T15:00:00Z')
        ->and($guardado->accion)->toBe('acceso.usuario.rol_cambiado')
        ->and($guardado->descripcion_accion)->toBe('Cambio de rol')
        ->and($guardado->actor_id)->toBe((string) $actor->getKey())
        ->and($guardado->actor_nombre)->toBe('Laura Méndez')
        ->and($guardado->actor_correo)->toBe('pmo@pmbok.local')
        ->and($guardado->actor_rol)->toBe('superadmin')
        ->and($guardado->elemento_tipo)->toBe('Usuario')
        ->and($guardado->elemento_id)->toBe('u1')
        ->and($guardado->elemento_descripcion)->toBe('Ana <ana@pmbok.local>')
        ->and($guardado->proyecto_id)->toBe('p1')
        ->and($guardado->cambios)->toBe([['campo' => 'rol', 'anterior' => 'administrador', 'nuevo' => 'superadmin']])
        ->and($guardado->datos)->toBe(['origen' => 'prueba']);
});

it('registra la IP y el navegador de la petición, con el navegador recortado a 255 caracteres', function () {
    Route::middleware('web')->post('/_prueba/auditar', function () {
        auditoria()->registrar('prueba.accion.hecha', 'Acción de prueba', correoIntentado: 'X@Y.com');

        return 'ok';
    });

    $this->withHeaders(['User-Agent' => str_repeat('a', 400)])
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.7'])
        ->post('/_prueba/auditar')->assertOk();

    $registro = RegistroAuditoria::query()->firstOrFail();

    expect($registro->ip)->toBe('10.0.0.7')
        ->and(mb_strlen($registro->navegador))->toBe(255)
        ->and($registro->actor_id)->toBeNull()
        ->and($registro->actor_nombre)->toBe('Visitante')
        ->and($registro->actor_correo)->toBe('x@y.com');
});

it('usa "Visitante" en una petición sin sesión aunque no haya correo intentado', function () {
    Route::middleware('web')->get('/_prueba/visitante', function () {
        auditoria()->registrar('prueba.accion.hecha', 'Acción de prueba');

        return 'ok';
    });

    $this->get('/_prueba/visitante')->assertOk();

    expect(RegistroAuditoria::query()->firstOrFail()->actor_nombre)->toBe('Visitante');
});

it('usa "Sistema" fuera de una petición web y sin usuario', function () {
    $registro = auditoria()->registrar('prueba.accion.hecha', 'Acción de prueba');

    expect($registro->actor_nombre)->toBe('Sistema')
        ->and($registro->actor_id)->toBeNull()
        ->and($registro->ip)->toBeNull()
        ->and($registro->navegador)->toBeNull()
        ->and($registro->cambios)->toBe([])
        ->and($registro->datos)->toBe([])
        ->and($registro->elemento_tipo)->toBeNull();
});

it('nunca guarda contraseñas, tokens ni secretos en cambios ni en datos', function (string $campo) {
    $registro = auditoria()->registrar(
        'prueba.accion.hecha',
        'Acción de prueba',
        cambios: [new Cambio($campo, 'viejo-valor-secreto', 'nuevo-valor-secreto')],
        datos: [$campo => 'valor-secreto', 'anidado' => [$campo => 'valor-secreto'], 'motivo' => 'visible'],
    );

    $json = json_encode(RegistroAuditoria::query()->findOrFail($registro->getKey())->toArray());

    expect($json)->not->toContain('secreto')
        ->and($registro->cambios[0])->toBe(['campo' => $campo, 'anterior' => '(valor protegido)', 'nuevo' => '(valor protegido)'])
        ->and($registro->datos['motivo'])->toBe('visible');
})->with(['password', 'remember_token', 'token', 'Contrasena_nueva', 'client_SECRET']);

it('propaga el error si no puede escribir la entrada', function () {
    RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));

    auditoria()->registrar('prueba.accion.hecha', 'Acción de prueba');
})->throws(RuntimeException::class, 'MongoDB no responde');

it('dentro de una transacción, su fallo deshace también el cambio de quien lo llama', function () {
    $usuario = User::factory()->create(['name' => 'Ana']);
    RegistroAuditoria::creating(fn () => throw new RuntimeException('falla la bitácora'));

    try {
        DB::connection('mongodb')->transaction(function () use ($usuario) {
            $usuario->update(['name' => 'Ana Torres']);
            auditoria()->registrar('prueba.accion.hecha', 'Acción de prueba');
        });
    } catch (RuntimeException) {
        // esperado
    }

    expect($usuario->fresh()->name)->toBe('Ana');
});
