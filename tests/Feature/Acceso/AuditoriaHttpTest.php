<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create(['name' => 'Laura Méndez', 'email' => 'laura@pmbok.local']);
    $this->registro = RegistroAuditoria::factory()->create([
        'ocurrido_en' => CarbonImmutable::parse('2026-12-05 15:30:00', 'UTC'),
        'accion' => 'acceso.usuario.editado',
        'descripcion_accion' => 'Edición de datos de usuario',
        'actor_id' => (string) $this->superadmin->getKey(),
        'actor_nombre' => 'Laura Méndez',
        'actor_correo' => 'laura@pmbok.local',
        'actor_rol' => 'superadmin',
        'elemento_tipo' => 'Usuario',
        'elemento_id' => 'abc123',
        'elemento_descripcion' => 'Ana Torres <ana@pmbok.local>',
        'cambios' => [
            ['campo' => 'name', 'anterior' => 'Ana', 'nuevo' => 'Ana Torres'],
            ['campo' => 'password', 'anterior' => '(valor protegido)', 'nuevo' => '(valor protegido)'],
        ],
        'ip' => '10.0.0.7',
        'navegador' => 'Firefox',
    ]);
});

it('lista las entradas con la hora de Guayaquil, la persona, la acción, el elemento y la IP', function () {
    $html = $this->actingAs($this->superadmin)->get('/auditoria')->assertOk()->getContent();

    expect($html)->toContain('05/12/2026 10:30')
        ->and($html)->toContain('Laura Méndez')
        ->and($html)->toContain('Edición de datos de usuario')
        ->and($html)->toContain('Ana Torres &lt;ana@pmbok.local&gt;')
        ->and($html)->toContain('10.0.0.7')
        ->and($html)->toContain('<caption')
        ->and($html)->toContain('<th scope="col"')
        ->and($html)->toContain(route('auditoria.show', $this->registro))
        ->and(substr_count($html, '<h1'))->toBe(1);
});

it('conserva los filtros al paginar', function () {
    RegistroAuditoria::factory()->count(30)->create(['accion' => 'acceso.sesion.iniciada']);

    $this->actingAs($this->superadmin)->get('/auditoria?accion=acceso.sesion.iniciada')
        ->assertOk()
        ->assertSee('accion=acceso.sesion.iniciada&amp;page=2', false);
});

it('valida que la fecha hasta no sea anterior a desde', function () {
    $this->actingAs($this->superadmin)->get('/auditoria?desde=2026-12-05&hasta=2026-12-01')
        ->assertSessionHasErrors(['hasta' => 'El campo fecha hasta debe ser una fecha igual o posterior a fecha desde.']);
});

it('muestra un estado vacío con la opción de quitar filtros', function () {
    $this->actingAs($this->superadmin)->get('/auditoria?accion=no.existe')
        ->assertOk()
        ->assertSeeText('No hay entradas que coincidan con los filtros.')
        ->assertSee('Quitar filtros');
});

it('muestra el detalle con los valores anterior y nuevo, protegiendo los secretos', function () {
    $html = $this->actingAs($this->superadmin)->get(route('auditoria.show', $this->registro))->assertOk()->getContent();

    expect($html)->toContain('<th scope="col"')
        ->and($html)->toContain('Valor anterior')
        ->and($html)->toContain('Valor nuevo')
        ->and($html)->toContain('Ana Torres')
        ->and($html)->toContain('(valor protegido)')
        ->and($html)->toContain('Firefox')
        ->and($html)->toContain('acceso.usuario.editado');
});

it('no ofrece formularios ni rutas para modificar o borrar entradas', function () {
    $html = $this->actingAs($this->superadmin)->get(route('auditoria.show', $this->registro))->getContent();

    expect($html)->not->toContain('name="_method"');
    $this->put("/auditoria/{$this->registro->getKey()}")->assertStatus(405);
    $this->delete("/auditoria/{$this->registro->getKey()}")->assertStatus(405);
    expect(collect(Route::getRoutes()->getRoutes())->filter(fn ($ruta) => str_starts_with($ruta->uri(), 'auditoria') && array_intersect($ruta->methods(), ['PUT', 'PATCH', 'DELETE', 'POST'])))->toBeEmpty();
});

it('responde 403 al gerente y 404 a una entrada inexistente', function () {
    $this->actingAs(User::factory()->gerente()->create())->get('/auditoria')->assertForbidden();
    $this->get(route('auditoria.show', $this->registro))->assertForbidden();

    $this->actingAs($this->superadmin)->get('/auditoria/000000000000000000000000')->assertNotFound();
});

it('no muestra contraseñas ni tokens en ninguna respuesta de la bitácora', function () {
    $usuario = User::factory()->create(['email' => 'ana@pmbok.local', 'password' => 'Secreta-123']);
    $this->post('/iniciar-sesion', ['email' => 'ana@pmbok.local', 'password' => 'mal']);
    $this->post('/recuperar-contrasena', ['email' => 'ana@pmbok.local']);
    $token = Password::broker()->createToken($usuario);
    $this->post('/restablecer-contrasena', ['token' => $token, 'email' => 'ana@pmbok.local', 'password' => 'Nueva-12345', 'password_confirmation' => 'Nueva-12345']);
    auth()->logout();

    $this->actingAs($this->superadmin);
    $paginas = [$this->get('/auditoria')->getContent()];
    foreach (RegistroAuditoria::all() as $registro) {
        $paginas[] = $this->get(route('auditoria.show', $registro))->getContent();
    }

    foreach ($paginas as $html) {
        expect($html)->not->toContain('Secreta-123')
            ->not->toContain('Nueva-12345')
            ->not->toContain($token)
            ->not->toContain($usuario->fresh()->password);
    }
});

it('muestra Bitácora en el menú solo al Superadmin', function () {
    $this->actingAs($this->superadmin)->get('/auditoria')->assertSee('href="'.route('auditoria.index').'"', false);
    $this->actingAs(User::factory()->gerente()->create())->get('/auditoria')->assertDontSee('href="'.route('auditoria.index').'"', false);
});
