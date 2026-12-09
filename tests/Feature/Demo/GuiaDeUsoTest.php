<?php

use App\Models\User;
use App\Services\Demo\GuiaDeUso;
use App\Services\Demo\PasoGuia;
use App\Services\Demo\SeccionGuia;
use Database\Seeders\DatabaseSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 012, historia 2: guía breve de uso por rol en la aplicación y en docs/guia-de-uso.md (FR-008 a FR-010).

it('pide iniciar sesión', function () {
    $this->get(route('demo.guia'))->assertRedirect(route('login'));
});

it('muestra al Superadmin su guía, con enlaces a sus pantallas', function () {
    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin)->get(route('demo.guia'))->assertOk()
        ->assertSee('id="titulo-pagina"', false)
        ->assertSeeInOrder(['Preparar el portafolio', 'Seguir el portafolio', 'Configurar los indicadores y los catálogos', 'Controlar y aprender'])
        ->assertSee('href="'.route('usuarios.index').'"', false)
        ->assertSee('href="'.route('cmi.indicadores.index').'"', false)
        ->assertSee('aria-current="page" class="font-semibold text-texto">Guía del superadmin', false)
        ->assertDontSee('Es la guía de otro rol');
});

it('muestra al gerente su guía por fases, sin enlaces a lo que no puede abrir', function () {
    $gerente = User::factory()->gerente()->create();

    $this->actingAs($gerente)->get(route('demo.guia'))->assertOk()
        ->assertSeeInOrder(['Empezar', 'Inicio', 'Planificación', 'Ejecución', 'Seguimiento y control', 'Cierre', 'Cuadro de mando'])
        ->assertSee('href="'.route('proyectos.index').'"', false);

    $this->actingAs($gerente)->get(route('demo.guia', ['rol' => 'superadmin']))->assertOk()
        ->assertSee('Es la guía de otro rol')
        ->assertSee('Crea la cuenta de cada gerente')
        ->assertDontSee('href="'.route('usuarios.index').'"', false)
        ->assertSee('href="'.route('cmi.index').'"', false);
});

it('rechaza un rol que no existe', function () {
    $this->actingAs(User::factory()->gerente()->create())->from(route('demo.guia'))
        ->get(route('demo.guia', ['rol' => 'sponsor']))
        ->assertRedirect(route('demo.guia'))->assertSessionHasErrors('rol');
});

it('ofrece al Superadmin el recorrido con los 5 proyectos de demostración', function () {
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(User::query()->where('email', 'pmo@pmbok.local')->firstOrFail())->get(route('demo.guia'))->assertOk()
        ->assertSee('5 proyectos que puedes abrir')
        ->assertSeeInOrder(['PRY-001', 'PRY-002', 'PRY-003', 'PRY-004', 'PRY-005']);
});

it('ofrece al gerente el recorrido solo con sus proyectos', function () {
    $this->seed(DatabaseSeeder::class);

    $this->actingAs(User::query()->where('email', 'gerente1@pmbok.local')->firstOrFail())->get(route('demo.guia'))->assertOk()
        ->assertSee('2 proyectos que puedes abrir')
        ->assertSee('PRY-001')->assertSee('PRY-004')
        ->assertDontSee('PRY-002')->assertDontSee('PRY-003')->assertDontSee('PRY-005');
});

it('no ofrece el recorrido si no hay datos de demostración', function () {
    $this->actingAs(User::factory()->superadmin()->create())->get(route('demo.guia'))->assertOk()
        ->assertDontSee('Recorrido con los datos de demostración');
});

it('tiene en docs/guia-de-uso.md las mismas secciones y pasos con enlace que la pantalla', function () {
    $documento = file_get_contents(base_path('docs/guia-de-uso.md'));
    $guia = app(GuiaDeUso::class);

    foreach (array_keys(GuiaDeUso::ROLES) as $rol) {
        foreach ($guia->secciones($rol) as $seccion) {
            expect($seccion)->toBeInstanceOf(SeccionGuia::class)
                ->and($documento)->toContain('### '.$seccion->titulo);
            foreach ($seccion->pasos as $paso) {
                expect($paso)->toBeInstanceOf(PasoGuia::class);
                if ($paso->ruta !== null) {
                    expect(Route::has($paso->ruta))->toBeTrue("La ruta {$paso->ruta} de la guía no existe");
                }
            }
        }
    }
});
