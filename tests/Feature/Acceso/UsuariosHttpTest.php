<?php

use App\Models\RegistroAuditoria;
use App\Models\Rol;
use App\Models\User;
use App\Notifications\Acceso\EstablecerContrasena;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    Notification::fake();
    $this->superadmin = User::factory()->superadmin()->create(['name' => 'Laura Méndez', 'email' => 'laura@pmbok.local']);
});

it('lista los usuarios en una tabla accesible con sus datos', function () {
    $this->travelTo(CarbonImmutable::parse('2026-03-15 15:00', 'UTC'));
    User::factory()->gerente()->create(['name' => 'Carlos Ruiz', 'email' => 'carlos@pmbok.local']);

    $html = $this->actingAs($this->superadmin)->get('/usuarios')->assertOk()->getContent();

    expect($html)->toContain('<caption')
        ->and($html)->toContain('<th scope="col"')
        ->and($html)->toContain('Carlos Ruiz')
        ->and($html)->toContain('carlos@pmbok.local')
        ->and($html)->toContain('Gerente de proyecto')
        ->and($html)->toContain('Activo')
        ->and($html)->toContain('Fecha de alta')
        ->and($html)->toContain('15/03/2026')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<search')
        ->and($html)->toContain(route('usuarios.create'));
});

it('filtra el listado y muestra un estado vacío con la opción de quitar filtros', function () {
    $this->actingAs($this->superadmin)->get('/usuarios?buscar=nadie')
        ->assertOk()
        ->assertSeeText('No hay usuarios que coincidan con los filtros.')
        ->assertSee('Quitar filtros');
});

it('conserva los filtros al paginar', function () {
    User::factory()->gerente()->count(30)->create();

    $this->actingAs($this->superadmin)->get('/usuarios?rol=administrador')
        ->assertOk()
        ->assertSee('rol=administrador&amp;page=2', false);
});

it('muestra el formulario de alta con los roles explicados', function () {
    $this->actingAs($this->superadmin)->get('/usuarios/crear')
        ->assertOk()
        ->assertSee('<label for="campo-name"', false)
        ->assertSee('autocomplete="off"', false)
        ->assertSee('type="radio"', false)
        ->assertSeeText('Gestiona solo los proyectos que tiene asignados.');
});

it('crea un usuario y avisa de que se envió el correo', function () {
    $this->actingAs($this->superadmin)
        ->post('/usuarios', ['name' => 'Ana Torres', 'email' => 'ana@pmbok.local', 'rol' => 'administrador'])
        ->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('status', 'Usuario creado. Le hemos enviado un correo para que establezca su contraseña.');

    Notification::assertSentTo(User::query()->where('email', 'ana@pmbok.local')->firstOrFail(), EstablecerContrasena::class);
});

it('vuelve con los datos conservados y los errores en línea', function () {
    $this->actingAs($this->superadmin)->from('/usuarios/crear')
        ->post('/usuarios', ['name' => '', 'email' => 'ana@pmbok.local', 'rol' => 'administrador'])
        ->assertRedirect('/usuarios/crear')
        ->assertSessionHasInput('email', 'ana@pmbok.local');

    $this->followingRedirects()->from('/usuarios/crear')
        ->post('/usuarios', ['name' => '', 'email' => 'ana@pmbok.local', 'rol' => 'administrador'])
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('resumen-errores', false)
        ->assertSee('value="ana@pmbok.local"', false);
});

it('edita un usuario', function () {
    $usuario = User::factory()->gerente()->create(['name' => 'Ana']);

    $this->actingAs($this->superadmin)->get("/usuarios/{$usuario->getKey()}/editar")->assertOk()->assertSee('value="Ana"', false);

    $this->put("/usuarios/{$usuario->getKey()}", ['name' => 'Ana Torres', 'email' => $usuario->email, 'rol' => 'administrador'])
        ->assertRedirect(route('usuarios.index'))
        ->assertSessionHas('status', 'Usuario actualizado.');

    expect($usuario->fresh()->name)->toBe('Ana Torres');
});

it('muestra el error del último Superadmin en el campo rol', function () {
    $this->actingAs($this->superadmin)->from("/usuarios/{$this->superadmin->getKey()}/editar")
        ->put("/usuarios/{$this->superadmin->getKey()}", ['name' => 'Laura', 'email' => $this->superadmin->email, 'rol' => 'administrador'])
        ->assertRedirect("/usuarios/{$this->superadmin->getKey()}/editar")
        ->assertSessionHasErrors(['rol' => 'No puedes quitar el rol de Superadmin al último Superadmin activo.']);
});

it('pide confirmación en una página aparte que explica los efectos y la enfoca en Cancelar', function () {
    $usuario = User::factory()->gerente()->create(['name' => 'Ana']);

    $html = $this->actingAs($this->superadmin)->get("/usuarios/{$usuario->getKey()}/desactivar")->assertOk()->getContent();

    expect($html)->toContain('¿Desactivar a Ana?')
        ->and($html)->toContain('no podrá iniciar sesión')
        ->and($html)->toContain('action="'.route('usuarios.desactivar', $usuario).'"')
        ->and($html)->toMatch('/<a[^>]*autofocus[^>]*>\s*Cancelar/');
});

it('desactiva, reactiva y reenvía el enlace con sus avisos', function () {
    $usuario = User::factory()->gerente()->create(['name' => 'Ana', 'email' => 'ana@pmbok.local']);
    $this->actingAs($this->superadmin);

    $this->post("/usuarios/{$usuario->getKey()}/desactivar")->assertRedirect(route('usuarios.edit', $usuario))
        ->assertSessionHas('status', 'Usuario desactivado. Ya no puede iniciar sesión.');
    expect($usuario->fresh()->activo)->toBeFalse();

    $this->post("/usuarios/{$usuario->getKey()}/reactivar")->assertRedirect(route('usuarios.edit', $usuario))
        ->assertSessionHas('status', 'Usuario reactivado.');

    $this->post("/usuarios/{$usuario->getKey()}/reenviar-enlace")->assertRedirect(route('usuarios.edit', $usuario))
        ->assertSessionHas('status', 'Enlace enviado a ana@pmbok.local.');
});

it('no deja al Superadmin desactivarse a sí mismo', function () {
    $this->actingAs($this->superadmin)->post("/usuarios/{$this->superadmin->getKey()}/desactivar")
        ->assertForbidden()
        ->assertSeeText('No puedes desactivar tu propia cuenta.');
});

it('responde 403 al gerente en todas las rutas de usuarios', function () {
    $gerente = User::factory()->gerente()->create();
    $otro = User::factory()->gerente()->create();
    $id = $otro->getKey();
    $this->actingAs($gerente);

    $this->get('/usuarios')->assertForbidden();
    $this->get('/usuarios/crear')->assertForbidden();
    $this->post('/usuarios', ['name' => 'X', 'email' => 'x@pmbok.local', 'rol' => 'superadmin'])->assertForbidden();
    $this->get("/usuarios/{$id}/editar")->assertForbidden();
    $this->put("/usuarios/{$id}", ['name' => 'X', 'email' => 'x@pmbok.local', 'rol' => 'superadmin'])->assertForbidden();
    $this->get("/usuarios/{$id}/desactivar")->assertForbidden();
    $this->post("/usuarios/{$id}/desactivar")->assertForbidden();
    $this->post("/usuarios/{$id}/reactivar")->assertForbidden();
    $this->post("/usuarios/{$id}/reenviar-enlace")->assertForbidden();

    expect(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->count())->toBe(9)
        ->and(User::query()->where('email', 'x@pmbok.local')->exists())->toBeFalse();
});

it('responde 404 a un usuario inexistente', function () {
    $this->actingAs($this->superadmin)->get('/usuarios/000000000000000000000000/editar')->assertNotFound();
    $this->get('/usuarios/no-es-un-id/editar')->assertNotFound();
});

it('aplica el cambio de rol en la siguiente petición del usuario afectado', function () {
    $otro = User::factory()->superadmin()->create();
    $this->actingAs($otro)->get('/usuarios')->assertOk();

    $this->actingAs($this->superadmin)->put("/usuarios/{$otro->getKey()}", ['name' => $otro->name, 'email' => $otro->email, 'rol' => 'administrador']);

    expect($otro->fresh()->rol)->toBe(Rol::Administrador);
    $this->actingAs($otro->fresh())->get('/usuarios')->assertForbidden();
});

it('saca del sistema en su siguiente petición a un usuario desactivado', function () {
    $usuario = User::factory()->superadmin()->create();
    $this->actingAs($usuario)->get('/usuarios')->assertOk();

    $this->actingAs($this->superadmin)->post("/usuarios/{$usuario->getKey()}/desactivar");

    $this->actingAs($usuario->fresh())->get('/usuarios')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('muestra Usuarios en el menú solo al Superadmin', function () {
    $this->actingAs($this->superadmin)->get('/usuarios')->assertSee('href="'.route('usuarios.index').'"', false);

    $this->actingAs(User::factory()->gerente()->create())->get('/usuarios')->assertForbidden()->assertDontSee('href="'.route('usuarios.index').'"', false);
});

it('deja volver a entrar con su contraseña a un usuario reactivado', function () {
    $usuario = User::factory()->gerente()->create(['email' => 'ana@pmbok.local', 'password' => 'Secreta-123']);
    $this->actingAs($this->superadmin);
    $this->post("/usuarios/{$usuario->getKey()}/desactivar");
    $this->post("/usuarios/{$usuario->getKey()}/reactivar");
    auth()->logout();
    $this->flushSession();

    $this->post('/iniciar-sesion', ['email' => 'ana@pmbok.local', 'password' => 'Secreta-123'])->assertRedirect(url('/'));
    $this->assertAuthenticatedAs($usuario->fresh());
});

it('filtra el listado por rol y por estado desde la pantalla', function () {
    User::factory()->gerente()->create(['name' => 'Carlos Ruiz', 'email' => 'carlos@pmbok.local']);
    User::factory()->gerente()->create(['name' => 'Diego Paredes', 'email' => 'diego@pmbok.local', 'activo' => false]);
    $this->actingAs($this->superadmin);

    $this->get('/usuarios?rol=administrador&estado=activos')->assertOk()
        ->assertSeeText('Carlos Ruiz')->assertDontSeeText('Diego Paredes')->assertDontSeeText($this->superadmin->email);

    $this->get('/usuarios?estado=desactivados')->assertOk()
        ->assertSeeText('Diego Paredes')->assertDontSeeText('Carlos Ruiz');
});
