<?php

/*
 * Catálogo vivo del sistema de diseño (/sistema-de-diseno): solo con sesión, enseña todos los componentes
 * y sus formularios de demostración no guardan nada.
 */

use App\Models\RegistroAuditoria;
use App\Models\User;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(fn () => $this->usuario = User::factory()->gerente()->create());

it('pide iniciar sesión', function () {
    $this->get('/sistema-de-diseno')->assertRedirect(route('login'));
    $this->post('/sistema-de-diseno/formulario')->assertRedirect(route('login'));
    $this->post('/sistema-de-diseno/confirmacion')->assertRedirect(route('login'));
});

it('enseña cada componente con un solo h1 y el indicador de fases en su hueco del layout', function () {
    $html = $this->actingAs($this->usuario)->get('/sistema-de-diseno')->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(3) // el de la página y el de cada diálogo de confirmación (claro y oscuro), cerrados
        ->and($html)->toContain('<title>Sistema de diseño · ')
        ->and($html)->toContain('Migas de pan')
        ->and($html)->toContain('aria-current="step"')
        ->and($html)->toContain('<code class="font-mono text-pequeno font-semibold text-texto">semaforo-amarillo</code>')
        ->and($html)->toContain('<search')
        ->and($html)->toContain('role="region"')
        ->and($html)->toContain('<nav aria-label="Paginación"')
        ->and($html)->toContain('Página 1 de 10')
        ->and($html)->toContain('Todavía no hay lecciones aprendidas.')
        ->and($html)->toContain('Semáforo rojo: ')
        ->and($html)->toContain('<dialog id="eliminar-riesgo"')
        ->and($html)->toContain('type="date"')
        ->and($html)->toContain('<textarea');
});

it('pagina las filas de ejemplo conservando los filtros', function () {
    $html = $this->actingAs($this->usuario)->get('/sistema-de-diseno?estado=rojo&page=3')->assertOk()->getContent();

    expect($html)->toContain('Página 3 de 10')
        ->and($html)->toContain('R-021')
        ->and($html)->toContain('estado=rojo&amp;page=2#tabla')
        ->and($html)->toContain('Quitar filtros');
});

it('muestra los errores en línea del formulario de demostración', function () {
    $this->actingAs($this->usuario)->from('/sistema-de-diseno')
        ->post('/sistema-de-diseno/formulario', ['fecha_limite' => '2000-01-01'])
        ->assertRedirect('/sistema-de-diseno')
        ->assertSessionHasErrors(['nombre', 'prioridad', 'categoria', 'fecha_limite']);

    $this->actingAs($this->usuario)->from('/sistema-de-diseno')->followingRedirects()
        ->post('/sistema-de-diseno/formulario', ['fecha_limite' => '2000-01-01'])
        ->assertSee('resumen-errores', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSeeText('La fecha límite no puede ser anterior a hoy.');
});

it('acepta el formulario válido y la confirmación sin guardar nada ni escribir en la bitácora', function () {
    $this->actingAs($this->usuario)
        ->post('/sistema-de-diseno/formulario', ['nombre' => 'Retraso del proveedor', 'prioridad' => 'alta', 'categoria' => 'externo', 'fecha_limite' => now()->addDay()->format('Y-m-d')])
        ->assertRedirect(route('diseno.catalogo').'#formulario')
        ->assertSessionHas('status');

    $this->actingAs($this->usuario)->post('/sistema-de-diseno/confirmacion')
        ->assertRedirect(route('diseno.catalogo').'#confirmacion')
        ->assertSessionHas('status', 'Ejemplo: aquí se ejecutaría la acción destructiva. No se ha cambiado nada.');

    expect(RegistroAuditoria::query()->count())->toBe(0);
});

it('enseña cada componente en modo claro y en modo oscuro sin repetir ids ni nombres de región', function () {
    $html = $this->actingAs(User::factory()->superadmin()->create())->get(route('diseno.catalogo'))->assertOk()->getContent();

    preg_match_all('/\sid="([^"]+)"/', $html, $ids);
    $repetidos = array_keys(array_filter(array_count_values($ids[1]), fn (int $veces) => $veces > 1));
    preg_match_all('/<(?:nav|search)[^>]*aria-label="([^"]+)"/', $html, $regiones);

    expect(substr_count($html, 'data-modo="claro"'))->toBe(10)
        ->and(substr_count($html, 'data-modo="oscuro"'))->toBe(10)
        ->and($repetidos)->toBe([])
        ->and(array_unique($regiones[1]))->toHaveCount(count($regiones[1]))
        ->and($html)->toContain('<dialog id="eliminar-riesgo-oscuro"')
        ->and($html)->toContain('id="boton-tema-claro" data-boton-tema')
        ->and($html)->toContain('id="boton-tema-oscuro" data-boton-tema')
        ->and($html)->toContain('#0b1120')
        ->and($html)->toContain('Hola, Laura Méndez');
});

it('muestra los errores del formulario en los dos modos, con el resumen enlazado al primero', function () {
    $this->actingAs(User::factory()->superadmin()->create());

    $html = $this->followingRedirects()->from(route('diseno.catalogo'))->post(route('diseno.validar'), [])->getContent();

    expect($html)->toContain('href="#campo-nombre"')
        ->and($html)->toMatch('/id="campo-nombre"[^>]*aria-invalid="true"/s')
        ->and($html)->toMatch('/id="campo-nombre-oscuro"[^>]*aria-invalid="true"/s');
});
