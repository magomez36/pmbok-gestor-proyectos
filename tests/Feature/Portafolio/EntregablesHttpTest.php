<?php

use App\Models\DefinicionEntregable;
use App\Models\EntregableProyecto;
use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Policies\Portafolio\DefinicionEntregablePolicy;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 5: configuración de los entregables por el Superadmin y entregables manuales del
// gerente (FR-014, FR-015; contracts/rutas-http.md; research D-29).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->superadmin = User::factory()->superadmin()->create();
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
});

function definicionDesdeFormulario(array $cambios = []): array
{
    return [
        'fase' => 'inicio',
        'nombre' => 'Reunión de arranque',
        'descripcion' => 'Reunión con el equipo para presentar el proyecto.',
        'dominios' => ['equipo', 'interesados'],
        'obligatorio' => '1',
        'orden' => '',
        ...$cambios,
    ];
}

describe('configuración de los entregables', function () {
    it('muestra una tabla por fase con todos los entregables, también los inactivos', function () {
        DefinicionEntregable::factory()->inactivo()->deFase(Fase::Cierre)->create(['nombre' => 'Encuesta retirada']);

        $this->actingAs($this->superadmin)->get(route('entregables.index'))
            ->assertOk()
            ->assertSeeTextInOrder(['Entregables por fase', '1. Inicio: 2 entregables', 'Acta de constitución aprobada por el sponsor', '2. Planificación: 9 entregables', '5. Cierre: 4 entregables', 'Encuesta retirada'])
            ->assertSeeText('Automático (spec 004)')
            ->assertSeeText('Inactivo')
            ->assertSeeText('Nuevo entregable');
    });

    it('crea un entregable manual en la fase elegida', function () {
        $this->actingAs($this->superadmin)->get(route('entregables.create', ['fase' => 'cierre']))
            ->assertOk()
            ->assertSee('<option value="cierre" selected', false)
            ->assertSee('name="dominios[]"', false)
            ->assertSee('id="campo-dominios"', false);

        $this->actingAs($this->superadmin)->post(route('entregables.store'), definicionDesdeFormulario())
            ->assertRedirect(route('entregables.index'))
            ->assertSessionHas('status', 'Entregable creado en la fase Inicio.');

        $definicion = DefinicionEntregable::query()->where('nombre', 'Reunión de arranque')->sole();
        expect($definicion->esManual())->toBeTrue()
            ->and($definicion->orden)->toBe(30)
            ->and($definicion->dominios)->toBe([DominioDesempeno::Interesados, DominioDesempeno::Equipo]);
    });

    it('valida el alta con mensajes en español', function (array $cambios, string $campo, string $mensaje) {
        $this->actingAs($this->superadmin)->from(route('entregables.create'))
            ->post(route('entregables.store'), definicionDesdeFormulario($cambios))
            ->assertRedirect(route('entregables.create'))
            ->assertSessionHasErrors([$campo => $mensaje]);
    })->with([
        'sin fase' => [['fase' => ''], 'fase', 'Elige la fase del entregable.'],
        'sin nombre' => [['nombre' => '  '], 'nombre', 'El campo nombre es obligatorio.'],
        'nombre largo' => [['nombre' => str_repeat('a', 151)], 'nombre', 'El campo nombre no debe tener más de 150 caracteres.'],
        'sin descripción' => [['descripcion' => ''], 'descripcion', 'El campo descripción es obligatorio.'],
        'sin dominios' => [['dominios' => []], 'dominios', 'Elige al menos un dominio de desempeño.'],
        'dominio inventado' => [['dominios' => ['magia']], 'dominios.0', 'Elige dominios de desempeño de la lista.'],
        'sin obligatoriedad' => [['obligatorio' => ''], 'obligatorio', 'Indica si el entregable es obligatorio para avanzar.'],
        'orden negativo' => [['orden' => '-1'], 'orden', 'El campo orden debe ser al menos 0.'],
    ]);

    it('edita un entregable sin cambiar su fase ni su modo', function () {
        $acta = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

        $this->actingAs($this->superadmin)->get(route('entregables.edit', $acta))
            ->assertOk()
            ->assertSeeText('Automático: lo marca la spec 004 cuando se cumple.')
            ->assertDontSee('name="fase"', false);

        $this->actingAs($this->superadmin)->put(route('entregables.update', $acta), [
            'fase' => 'cierre', 'nombre' => $acta->nombre, 'descripcion' => $acta->descripcion,
            'dominios' => ['interesados'], 'obligatorio' => '0', 'activo' => '1', 'orden' => '10',
        ])->assertRedirect(route('entregables.index'))->assertSessionHas('status', 'Entregable actualizado.');

        $acta->refresh();
        expect($acta->fase)->toBe(Fase::Inicio)
            ->and($acta->obligatorio)->toBeFalse()
            ->and(RegistroAuditoria::query()->sole()->accion)->toBe('portafolio.definicion_entregable.editada');
    });

    it('pide el estado y el orden al editar', function () {
        $acta = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

        $this->actingAs($this->superadmin)->put(route('entregables.update', $acta), [
            'nombre' => $acta->nombre, 'descripcion' => $acta->descripcion, 'dominios' => ['interesados'], 'obligatorio' => '1',
        ])->assertSessionHasErrors(['activo' => 'Indica si el entregable está activo.', 'orden' => 'El campo orden es obligatorio.']);
    });

    it('no tiene ruta para borrar entregables', function () {
        $acta = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

        $this->actingAs($this->superadmin)->delete('/configuracion/entregables/'.$acta->id)->assertStatus(405);
        expect(DefinicionEntregable::query()->whereKey($acta->id)->exists())->toBeTrue();
    });

    it('responde 403 a un gerente en toda la configuración', function (string $metodo, string $ruta) {
        $acta = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();
        $url = str_contains($ruta, 'edit') || str_contains($ruta, 'update') ? route($ruta, $acta) : route($ruta);

        $this->actingAs($this->gerente)->call($metodo, $url, definicionDesdeFormulario(['activo' => '1', 'orden' => '1']))
            ->assertForbidden()
            ->assertSee(DefinicionEntregablePolicy::MENSAJE);

        expect(DefinicionEntregable::query()->count())->toBe(22);
    })->with([
        ['GET', 'entregables.index'],
        ['GET', 'entregables.create'],
        ['POST', 'entregables.store'],
        ['GET', 'entregables.edit'],
        ['PUT', 'entregables.update'],
    ]);
});

describe('entregables manuales', function () {
    beforeEach(function () {
        $this->manual = DefinicionEntregable::factory()->manual()->create(['nombre' => 'Reunión de arranque', 'orden' => 30]);
    });

    it('el detalle ofrece completar los manuales, no los automáticos', function () {
        $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))
            ->assertOk()
            ->assertSee(route('proyectos.entregables.completar.formulario', [$this->proyecto, $this->manual->clave]), false)
            ->assertDontSee(route('proyectos.entregables.completar.formulario', [$this->proyecto, 'inicio.acta_constitucion']), false)
            ->assertSeeText('Automático: Se completa cuando el sponsor aprueba el acta de constitución del proyecto.');
    });

    it('el Superadmin no ve acciones sobre los entregables', function () {
        $this->actingAs($this->superadmin)->get(route('proyectos.show', $this->proyecto))
            ->assertOk()
            ->assertDontSee(route('proyectos.entregables.completar.formulario', [$this->proyecto, $this->manual->clave]), false);
    });

    it('el gerente completa un manual con un comentario y después lo reabre con un motivo', function () {
        $this->actingAs($this->gerente)->get(route('proyectos.entregables.completar.formulario', [$this->proyecto, $this->manual->clave]))
            ->assertOk()
            ->assertSeeText('Completar Reunión de arranque')
            ->assertSee('aria-current="step"', false)
            ->assertSeeText('Marcar como completo');

        $this->actingAs($this->gerente)
            ->post(route('proyectos.entregables.completar', [$this->proyecto, $this->manual->clave]), ['comentario' => 'Celebrada el lunes.'])
            ->assertRedirect(route('proyectos.show', $this->proyecto))
            ->assertSessionHas('status', 'Entregable completado.');

        $this->actingAs($this->gerente)->get(route('proyectos.show', $this->proyecto))
            ->assertSee(route('proyectos.entregables.reabrir.formulario', [$this->proyecto, $this->manual->clave]), false)
            ->assertSeeText('Celebrada el lunes.');

        $this->actingAs($this->gerente)->get(route('proyectos.entregables.reabrir.formulario', [$this->proyecto, $this->manual->clave]))
            ->assertOk()
            ->assertSeeText('Motivo');

        $this->actingAs($this->gerente)
            ->post(route('proyectos.entregables.reabrir', [$this->proyecto, $this->manual->clave]), ['comentario' => 'Faltó el área financiera.'])
            ->assertRedirect(route('proyectos.show', $this->proyecto))
            ->assertSessionHas('status', 'Entregable reabierto.');

        expect(EntregableProyecto::query()->sole()->completado)->toBeFalse();
    });

    it('pide el comentario o el motivo', function () {
        $formulario = route('proyectos.entregables.completar.formulario', [$this->proyecto, $this->manual->clave]);

        $this->actingAs($this->gerente)->from($formulario)
            ->post(route('proyectos.entregables.completar', [$this->proyecto, $this->manual->clave]), ['comentario' => ''])
            ->assertRedirect($formulario)
            ->assertSessionHasErrors(['comentario' => 'El campo comentario es obligatorio.']);

        $this->actingAs($this->gerente)
            ->post(route('proyectos.entregables.reabrir', [$this->proyecto, $this->manual->clave]), ['comentario' => str_repeat('a', 1001)])
            ->assertSessionHasErrors(['comentario' => 'El campo motivo no debe tener más de 1000 caracteres.']);
    });

    it('no deja completar a mano un automático ni repetir la acción', function () {
        $acta = DefinicionEntregable::query()->where('clave', 'inicio.acta_constitucion')->firstOrFail();

        $this->actingAs($this->gerente)->get(route('proyectos.entregables.completar.formulario', [$this->proyecto, $acta->clave]))
            ->assertRedirect(route('proyectos.show', $this->proyecto))
            ->assertSessionHasErrors(['entregable' => "Este entregable se completa automáticamente cuando se cumple: {$acta->descripcion}"]);

        $this->actingAs($this->gerente)->post(route('proyectos.entregables.completar', [$this->proyecto, $acta->clave]), ['comentario' => 'Hecho.'])
            ->assertRedirect(route('proyectos.show', $this->proyecto))
            ->assertSessionHasErrors('entregable');

        $this->actingAs($this->gerente)->post(route('proyectos.entregables.reabrir', [$this->proyecto, $this->manual->clave]), ['comentario' => 'Motivo.'])
            ->assertSessionHasErrors(['entregable' => 'Este entregable no está completo.']);

        $this->actingAs($this->gerente)->followingRedirects()
            ->post(route('proyectos.entregables.reabrir', [$this->proyecto, $this->manual->clave]), ['comentario' => 'Motivo.'])
            ->assertOk()
            ->assertSee('href="#campo-entregable"', false)
            ->assertSee('id="campo-entregable"', false);

        expect(EntregableProyecto::query()->count())->toBe(0);
    });
});
