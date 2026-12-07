<?php

use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Portafolio\Soporte\Fases;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 003, historia 3: pantallas del paso de fase, el retroceso y el cierre (FR-016 a FR-019, SC-002;
// contracts/rutas-http.md → "Paso de fase"; research D-01, D-02, D-28).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-03-15 15:00', 'UTC'));
    $this->superadmin = User::factory()->superadmin()->create();
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
});

function aprobacionValida(Fase $fase, array $cambios = []): array
{
    return ['fase' => $fase->value, 'fecha_aprobacion' => '2026-03-14', 'aprobado_por' => 'Rosa Vega', 'rol_aprobador' => 'Sponsor', 'comentario' => 'Acta aprobada en el comité.', ...$cambios];
}

it('muestra el formulario del paso con los obligatorios completos y la aprobación que pide', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Fases::completarObligatorios($proyecto);

    $html = $this->actingAs($this->gerente)->get(route('proyectos.fase.avanzar.formulario', $proyecto))->assertOk()->getContent();

    expect($html)->toContain('Pasar a Planificación')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('Acta de constitución aprobada por el sponsor')
        ->and($html)->toContain('Registro de interesados con su poder e interés')
        ->and($html)->toContain('name="fecha_aprobacion"')
        ->and($html)->toContain('max="2026-03-15"')
        ->and($html)->toContain('name="aprobado_por"')
        ->and($html)->toContain('name="rol_aprobador"')
        ->and($html)->toContain('name="comentario"')
        ->and($html)->toContain('name="fase" value="inicio"')
        ->and($html)->toContain('aria-current="step"');
});

it('lleva al detalle con lo que falta si se intenta pasar sin los obligatorios', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();

    $this->actingAs($this->gerente)->get(route('proyectos.fase.avanzar.formulario', $proyecto))
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHasErrors(['fase' => 'Faltan entregables obligatorios: Acta de constitución aprobada por el sponsor y Registro de interesados con su poder e interés.']);
});

it('registra el paso de fase y vuelve al detalle con un aviso', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Fases::completarObligatorios($proyecto);

    $this->actingAs($this->gerente)->post(route('proyectos.fase.avanzar', $proyecto), aprobacionValida(Fase::Inicio))
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHas('status', 'El proyecto pasó a Planificación.');

    $proyecto->refresh();
    expect($proyecto->fase)->toBe(Fase::Planificacion)
        ->and($proyecto->transiciones[0]['aprobacion'])->toBe(['fecha' => '2026-03-14', 'nombre' => 'Rosa Vega', 'rol' => 'Sponsor']);
});

it('valida la aprobación con mensajes en español y conserva lo escrito', function (array $cambios, string $campo, string $mensaje) {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Fases::completarObligatorios($proyecto);
    $formulario = route('proyectos.fase.avanzar.formulario', $proyecto);

    $this->actingAs($this->gerente)->from($formulario)->post(route('proyectos.fase.avanzar', $proyecto), aprobacionValida(Fase::Inicio, $cambios))
        ->assertRedirect($formulario)
        ->assertSessionHasErrors([$campo => $mensaje])
        ->assertSessionHasInput('aprobado_por', $cambios['aprobado_por'] ?? 'Rosa Vega');

    expect($proyecto->refresh()->fase)->toBe(Fase::Inicio);
})->with([
    'sin fecha' => [['fecha_aprobacion' => ''], 'fecha_aprobacion', 'El campo fecha de la aprobación es obligatorio.'],
    'fecha sin formato' => [['fecha_aprobacion' => '14/03/2026'], 'fecha_aprobacion', 'La fecha de la aprobación debe tener el formato AAAA-MM-DD.'],
    'fecha futura' => [['fecha_aprobacion' => '2026-03-16'], 'fecha_aprobacion', 'La fecha de la aprobación no puede ser posterior a hoy.'],
    'sin quién aprobó' => [['aprobado_por' => ''], 'aprobado_por', 'El campo quién aprobó es obligatorio.'],
    'quién aprobó largo' => [['aprobado_por' => str_repeat('a', 151)], 'aprobado_por', 'El campo quién aprobó no debe tener más de 150 caracteres.'],
    'sin rol' => [['rol_aprobador' => ''], 'rol_aprobador', 'El campo rol de quien aprobó es obligatorio.'],
    'rol largo' => [['rol_aprobador' => str_repeat('a', 151)], 'rol_aprobador', 'El campo rol de quien aprobó no debe tener más de 150 caracteres.'],
    'sin comentario' => [['comentario' => ''], 'comentario', 'El campo comentario es obligatorio.'],
    'comentario largo' => [['comentario' => str_repeat('a', 1001)], 'comentario', 'El campo comentario no debe tener más de 1000 caracteres.'],
    'fase inexistente' => [['fase' => 'otra'], 'fase', 'La fase del proyecto cambió mientras tanto. Revisa la situación actual antes de volver a intentarlo.'],
]);

it('interpreta "hoy" en la zona de presentación', function () {
    // 03:00 UTC del 15 son las 22:00 del 14 en Guayaquil: el 15 todavía es futuro.
    $this->travelTo(CarbonImmutable::parse('2026-03-15 03:00', 'UTC'));
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();
    Fases::completarObligatorios($proyecto);

    $this->actingAs($this->gerente)->post(route('proyectos.fase.avanzar', $proyecto), aprobacionValida(Fase::Inicio, ['fecha_aprobacion' => '2026-03-15']))
        ->assertSessionHasErrors(['fecha_aprobacion' => 'La fecha de la aprobación no puede ser posterior a hoy.']);
});

it('rechaza el paso si la fase cambió mientras tanto y lleva al detalle', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    Fases::completarObligatorios($proyecto);

    $this->actingAs($this->gerente)->post(route('proyectos.fase.avanzar', $proyecto), aprobacionValida(Fase::Inicio))
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHasErrors(['fase' => 'La fase del proyecto cambió mientras tanto. Revisa la situación actual antes de volver a intentarlo.']);

    expect($proyecto->refresh()->fase)->toBe(Fase::Planificacion);
});

it('pide confirmar el cierre antes de cerrar el proyecto', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Cierre)->create(['nombre' => 'Biblioteca digital']);
    Fases::completarObligatorios($proyecto);
    $formulario = route('proyectos.fase.avanzar.formulario', $proyecto);

    $html = $this->actingAs($this->gerente)->get($formulario)->assertOk()->getContent();
    expect($html)->toContain('Cerrar el proyecto')
        ->and($html)->toContain('method="GET"')
        ->and($html)->toContain('name="revisar"');

    $revision = $this->actingAs($this->gerente)->get($formulario.'?'.http_build_query([...aprobacionValida(Fase::Cierre), 'revisar' => '1']))->assertOk()->getContent();
    expect($revision)->toContain('¿Cerrar el proyecto Biblioteca digital?')
        ->and($revision)->toContain('El cierre es definitivo')
        ->and($revision)->toContain('Rosa Vega')
        ->and($revision)->toContain('autofocus')
        ->and($revision)->toContain('Sí, cerrar el proyecto')
        ->and($proyecto->refresh()->estado)->toBe(EstadoProyecto::EnCurso);

    $this->actingAs($this->gerente)->post(route('proyectos.fase.avanzar', $proyecto), aprobacionValida(Fase::Cierre))
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHas('status', 'Proyecto cerrado.');

    expect($proyecto->refresh()->estado)->toBe(EstadoProyecto::Cerrado);
});

it('vuelve al formulario del cierre con los errores si la revisión no es válida', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Cierre)->create();
    Fases::completarObligatorios($proyecto);
    $formulario = route('proyectos.fase.avanzar.formulario', $proyecto);

    $this->actingAs($this->gerente)->get($formulario.'?'.http_build_query([...aprobacionValida(Fase::Cierre, ['comentario' => '']), 'revisar' => '1']))
        ->assertRedirect($formulario)
        ->assertSessionHasErrors(['comentario' => 'El campo comentario es obligatorio.'])
        ->assertSessionHasInput('aprobado_por', 'Rosa Vega');
});

it('pide el motivo y confirmar antes de retroceder, y retrocede una fase', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
    $formulario = route('proyectos.fase.retroceder.confirmar', $proyecto);

    $html = $this->actingAs($this->gerente)->get($formulario)->assertOk()->getContent();
    expect($html)->toContain('Volver a Planificación')
        ->and($html)->toContain('name="motivo"')
        ->and($html)->toContain('name="fase" value="ejecucion"');

    $this->actingAs($this->gerente)->get($formulario.'?'.http_build_query(['fase' => 'ejecucion', 'motivo' => '', 'revisar' => '1']))
        ->assertRedirect($formulario)
        ->assertSessionHasErrors(['motivo' => 'El campo motivo es obligatorio.']);

    $revision = $this->actingAs($this->gerente)->get($formulario.'?'.http_build_query(['fase' => 'ejecucion', 'motivo' => 'Cambio de alcance aprobado.', 'revisar' => '1']))->assertOk()->getContent();
    expect($revision)->toContain('¿Volver a Planificación?')
        ->and($revision)->toContain('Los entregables completos no se reabren')
        ->and($revision)->toContain('Cambio de alcance aprobado.')
        ->and($revision)->toContain('autofocus')
        ->and($revision)->toContain('Sí, volver a Planificación');

    $this->actingAs($this->gerente)->post(route('proyectos.fase.retroceder', $proyecto), ['fase' => 'ejecucion', 'motivo' => 'Cambio de alcance aprobado.'])
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHas('status', 'El proyecto volvió a Planificación.');

    expect($proyecto->refresh()->fase)->toBe(Fase::Planificacion);
});

it('valida el motivo del retroceso', function (string $motivo, string $mensaje) {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();

    $this->actingAs($this->gerente)->post(route('proyectos.fase.retroceder', $proyecto), ['fase' => 'ejecucion', 'motivo' => $motivo])
        ->assertSessionHasErrors(['motivo' => $mensaje]);

    expect($proyecto->refresh()->fase)->toBe(Fase::Ejecucion);
})->with([
    'vacío' => ['   ', 'El campo motivo es obligatorio.'],
    'largo' => [str_repeat('a', 1001), 'El campo motivo no debe tener más de 1000 caracteres.'],
]);

it('no ofrece retroceder desde Inicio', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->create();

    $this->actingAs($this->gerente)->get(route('proyectos.fase.retroceder.confirmar', $proyecto))
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHasErrors(['fase' => 'El proyecto está en la primera fase.']);
});

it('no deja cambiar de fase un proyecto en pausa', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->enPausa()->create();
    Fases::completarObligatorios($proyecto);

    $this->actingAs($this->gerente)->get(route('proyectos.fase.avanzar.formulario', $proyecto))
        ->assertRedirect(route('proyectos.show', $proyecto))
        ->assertSessionHasErrors(['fase' => 'El proyecto está en pausa: no se puede cambiar de fase.']);
    $this->actingAs($this->gerente)->post(route('proyectos.fase.retroceder', $proyecto), ['fase' => 'ejecucion', 'motivo' => 'Motivo.'])
        ->assertSessionHasErrors(['fase' => 'El proyecto está en pausa: no se puede cambiar de fase.']);
});

it('responde 403 de solo lectura al Superadmin en las cuatro rutas', function () {
    $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
    Fases::completarObligatorios($proyecto);
    $mensaje = 'Como Superadmin tienes acceso de solo lectura al contenido de los proyectos.';

    $this->actingAs($this->superadmin)->get(route('proyectos.fase.avanzar.formulario', $proyecto))->assertForbidden()->assertSee($mensaje);
    $this->actingAs($this->superadmin)->post(route('proyectos.fase.avanzar', $proyecto), aprobacionValida(Fase::Ejecucion))->assertForbidden();
    $this->actingAs($this->superadmin)->get(route('proyectos.fase.retroceder.confirmar', $proyecto))->assertForbidden();
    $this->actingAs($this->superadmin)->post(route('proyectos.fase.retroceder', $proyecto), ['fase' => 'ejecucion', 'motivo' => 'Motivo.'])->assertForbidden();

    expect($proyecto->refresh()->fase)->toBe(Fase::Ejecucion)
        ->and(RegistroAuditoria::query()->where('accion', 'acceso.denegado')->count())->toBe(4);
});

it('muestra en el detalle las acciones de fase según el rol y la situación', function () {
    $lista = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    Fases::completarObligatorios($lista);
    $conFaltantes = Proyecto::factory()->paraGerente($this->gerente)->create();
    $enPausa = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->enPausa()->create();

    $this->actingAs($this->gerente)->get(route('proyectos.show', $lista))
        ->assertSee(route('proyectos.fase.avanzar.formulario', $lista))
        ->assertSeeText('Pasar a Ejecución')
        ->assertSee(route('proyectos.fase.retroceder.confirmar', $lista))
        ->assertSeeText('Volver a Inicio');

    $this->actingAs($this->gerente)->get(route('proyectos.show', $conFaltantes))
        ->assertDontSee(route('proyectos.fase.avanzar.formulario', $conFaltantes))
        ->assertDontSee(route('proyectos.fase.retroceder.confirmar', $conFaltantes))
        ->assertSeeText('Faltan 2 entregables obligatorios');

    $this->actingAs($this->gerente)->get(route('proyectos.show', $enPausa))
        ->assertDontSee(route('proyectos.fase.avanzar.formulario', $enPausa))
        ->assertSeeText('El proyecto está en pausa');

    $this->actingAs($this->superadmin)->get(route('proyectos.show', $lista))
        ->assertOk()
        ->assertDontSee(route('proyectos.fase.avanzar.formulario', $lista))
        ->assertDontSee(route('proyectos.fase.retroceder.confirmar', $lista))
        ->assertSeeText('Lista para pasar a Ejecución');
});
