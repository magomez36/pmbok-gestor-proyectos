<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Notifications\Acceso\EstablecerContrasena;
use App\Notifications\Acceso\RestablecerContrasena;
use Illuminate\Support\Facades\Notification;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

/*
 * FR-024 y SC-006: cada acción del catálogo de data-model.md ("Acciones que registra la 002") deja su
 * entrada en la bitácora, recorriendo los flujos reales por HTTP, y ninguna entrada guarda una
 * contraseña, un hash o un token de los usados.
 */
it('registra todas las acciones del catálogo y ninguna guarda secretos', function () {
    Notification::fake();
    $secretos = ['Pmbok-Clave-1', 'Pmbok-Clave-2', 'Equivocada-9'];

    $superadmin = User::factory()->superadmin()->create(['email' => 'pmo@pmbok.local', 'password' => $secretos[0]]);
    $otroSuperadmin = User::factory()->superadmin()->create();

    // Sesión: fallida, iniciada y cerrada.
    $this->post('/iniciar-sesion', ['email' => 'pmo@pmbok.local', 'password' => $secretos[2]]);
    $this->post('/iniciar-sesion', ['email' => 'pmo@pmbok.local', 'password' => $secretos[0]]);
    $this->post('/cerrar-sesion');

    // Gestión de usuarios.
    $this->actingAs($superadmin);
    $this->post('/usuarios', ['name' => 'Ana Torres', 'email' => 'ana@pmbok.local', 'rol' => 'administrador']);
    $ana = User::query()->where('email', 'ana@pmbok.local')->firstOrFail();
    $tokenAlta = null;
    Notification::assertSentTo($ana, EstablecerContrasena::class, function ($notificacion) use (&$tokenAlta) {
        $tokenAlta = $notificacion->token;

        return true;
    });
    $this->put("/usuarios/{$ana->getKey()}", ['name' => 'Ana Torres P.', 'email' => 'ana@pmbok.local', 'rol' => 'superadmin']);
    $this->post("/usuarios/{$ana->getKey()}/reenviar-enlace");
    $this->post("/usuarios/{$otroSuperadmin->getKey()}/desactivar");
    $this->post("/usuarios/{$otroSuperadmin->getKey()}/reactivar");

    // Acceso denegado: un gerente en la gestión de usuarios (sesión nueva: auth.session la cerraría
    // al ver el hash de contraseña de otra persona).
    $this->flushSession();
    $this->actingAs(User::factory()->gerente()->create())->get('/usuarios');
    auth()->logout();

    // Recuperación y restablecimiento.
    $this->post('/recuperar-contrasena', ['email' => 'pmo@pmbok.local']);
    $tokenRecuperacion = null;
    Notification::assertSentTo($superadmin, RestablecerContrasena::class, function ($notificacion) use (&$tokenRecuperacion) {
        $tokenRecuperacion = $notificacion->token;

        return true;
    });
    $this->post('/restablecer-contrasena', [
        'token' => $tokenRecuperacion, 'email' => 'pmo@pmbok.local', 'password' => $secretos[1], 'password_confirmation' => $secretos[1],
    ])->assertRedirect(url('/'));

    $catalogo = [
        'acceso.sesion.iniciada', 'acceso.sesion.fallida', 'acceso.sesion.cerrada',
        'acceso.contrasena.enlace_solicitado', 'acceso.contrasena.restablecida',
        'acceso.usuario.creado', 'acceso.usuario.editado', 'acceso.usuario.rol_cambiado',
        'acceso.usuario.desactivado', 'acceso.usuario.reactivado', 'acceso.usuario.enlace_reenviado',
        'acceso.denegado',
    ];
    $registradas = RegistroAuditoria::query()->pluck('accion')->unique()->sort()->values()->all();

    expect($registradas)->toEqualCanonicalizing($catalogo);

    $prohibidos = [...$secretos, $tokenAlta, $tokenRecuperacion, ...User::query()->pluck('password')->filter()->all()];
    $bitacora = RegistroAuditoria::query()->get()->map(fn ($registro) => json_encode($registro->getAttributes(), JSON_UNESCAPED_UNICODE))->implode("\n");

    foreach ($prohibidos as $secreto) {
        expect($bitacora)->not->toContain($secreto);
    }
});
