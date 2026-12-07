<?php

use App\Http\Controllers\Inicio\ActaConstitucionController;
use App\Models\ActaConstitucion;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inicio\ActaConstitucionService;
use App\Services\Inicio\ReglasInicio;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 1: pantallas del acta de constitución (FR-001 a FR-003, FR-018, FR-019;
// contracts/rutas-http.md → "Acta de constitución"; research D-10, D-11).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100', 'nombre' => 'Portal de admisiones']);
    $this->actingAs($this->gerente);
});

it('sin acta muestra el estado vacío con la acción de redactarla y el indicador del ciclo de vida', function () {
    $this->get(route('inicio.acta.show', $this->proyecto))
        ->assertOk()
        ->assertSee('Todavía no hay acta de constitución.')
        ->assertSee('Redactar el acta')
        ->assertSee('aria-label="Ciclo de vida de PRY-100', false)
        ->assertSee('Faltan 2 entregables obligatorios')
        ->assertSee(route('inicio.interesados.index', $this->proyecto), false);
});

it('redacta el acta desde el formulario y la muestra con las fechas, el importe y las listas', function () {
    $this->get(route('inicio.acta.create', $this->proyecto))
        ->assertOk()
        ->assertSee('Redactar el acta de constitución')
        ->assertSee('name="presupuesto"', false)
        ->assertSee('Sponsor del proyecto');

    $this->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa())
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHas('status', 'Acta de constitución guardada como borrador.');

    $this->get(route('inicio.acta.show', $this->proyecto))
        ->assertOk()
        ->assertSee('Borrador')
        ->assertSee('$ 45.000,50')
        ->assertSee('<time datetime="2027-03-15">15/03/2027</time>', false)
        ->assertSee('<time datetime="2027-12-31">31/12/2027</time>', false)
        ->assertSee('Rosa Vega')
        ->assertSee('Vicerrectora académica')
        ->assertSeeInOrder(['Supuestos', 'El equipo de TI dedica dos personas.', 'Los usuarios clave participan en las pruebas.', 'Restricciones'])
        ->assertSee('Editar el acta')
        ->assertSee('Registrar la aprobación');
});

it('muestra el mismo día que se escribió en los finales de mes y de año', function (string $inicio, string $fin, string $visibleInicio, string $visibleFin) {
    $this->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa([
        'fecha_inicio_preliminar' => $inicio, 'fecha_fin_preliminar' => $fin,
    ]))->assertSessionHasNoErrors();

    $this->get(route('inicio.acta.show', $this->proyecto))
        ->assertSee(">{$visibleInicio}</time>", false)
        ->assertSee(">{$visibleFin}</time>", false);
})->with([
    'fin de mes' => ['2027-04-30', '2027-05-31', '30/04/2027', '31/05/2027'],
    'febrero bisiesto' => ['2028-02-29', '2028-03-01', '29/02/2028', '01/03/2028'],
    'fin e inicio de año' => ['2027-12-31', '2028-01-01', '31/12/2027', '01/01/2028'],
]);

it('edita el acta en borrador con el formulario relleno', function () {
    app(ActaConstitucionService::class)->crear($this->proyecto, Inicio::datosDeActa());

    $this->get(route('inicio.acta.edit', $this->proyecto))
        ->assertOk()
        ->assertSee('value="45000,50"', false)
        ->assertSee('value="2027-03-15"', false)
        ->assertSee('value="2027-12-31"', false);

    $this->put(route('inicio.acta.update', $this->proyecto), Inicio::formularioDeActa(['presupuesto' => '50.000']))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHas('status', 'Acta de constitución actualizada.');

    expect(ActaConstitucion::query()->sole()->presupuesto_preliminar_centavos)->toBe(5_000_000);
});

it('sin acta, la edición lleva al alta', function () {
    $this->get(route('inicio.acta.edit', $this->proyecto))
        ->assertRedirect(route('inicio.acta.create', $this->proyecto))
        ->assertSessionHasNoErrors();
});

it('con el acta aprobada, la edición lleva a la ficha con el motivo', function () {
    $servicio = app(ActaConstitucionService::class);
    $servicio->aprobar($servicio->crear($this->proyecto, Inicio::datosDeActa()), '2026-11-30', 'Comité.');

    $this->get(route('inicio.acta.edit', $this->proyecto))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHasErrors(['acta' => ActaConstitucionService::MENSAJE_APROBADA_NO_EDITABLE]);
});

it('fuera de Inicio, el motivo de la fase va antes que el de acta aprobada o el de falta de acta', function () {
    $this->proyecto->forceFill(['fase' => Fase::Planificacion])->save();
    $motivo = app(ReglasInicio::class)->impedimentoParaActa($this->proyecto);

    $this->get(route('inicio.acta.edit', $this->proyecto))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHasErrors(['acta' => $motivo]);

    ActaConstitucion::factory()->aprobada()->create(['proyecto_id' => $this->proyecto->id]);

    $this->get(route('inicio.acta.edit', $this->proyecto))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHasErrors(['acta' => $motivo]);
});

it('si ya existe el acta, el alta lleva a editarla con un aviso', function () {
    app(ActaConstitucionService::class)->crear($this->proyecto, Inicio::datosDeActa());

    $this->get(route('inicio.acta.create', $this->proyecto))->assertRedirect(route('inicio.acta.edit', $this->proyecto));
    $this->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa())
        ->assertRedirect(route('inicio.acta.edit', $this->proyecto))
        ->assertSessionHas('status', ActaConstitucionController::AVISO_YA_EXISTE);

    expect(ActaConstitucion::query()->count())->toBe(1);
});

it('fuera de Inicio muestra el acta en modo lectura con el motivo y no deja cambiarla', function () {
    app(ActaConstitucionService::class)->crear($this->proyecto, Inicio::datosDeActa());
    $this->proyecto->forceFill(['fase' => Fase::Planificacion])->save();
    $motivo = 'El proyecto está en la fase de Planificación: el acta de constitución solo se puede cambiar en la fase de Inicio.';

    $this->get(route('inicio.acta.show', $this->proyecto))
        ->assertOk()
        ->assertSee('Solo lectura')
        ->assertSee($motivo)
        ->assertDontSee('Editar el acta')
        ->assertDontSee('Registrar la aprobación');

    $this->get(route('inicio.acta.edit', $this->proyecto))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHasErrors(['acta' => $motivo]);
    $this->put(route('inicio.acta.update', $this->proyecto), Inicio::formularioDeActa(['presupuesto' => '1']))
        ->assertRedirect(route('inicio.acta.show', $this->proyecto))
        ->assertSessionHasErrors('acta');

    expect(ActaConstitucion::query()->sole()->presupuesto_preliminar_centavos)->toBe(4_500_050);
});

it('con el proyecto cerrado no deja redactar el acta', function () {
    $this->proyecto->forceFill(['fase' => Fase::Cierre, 'estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()])->save();

    $this->get(route('inicio.acta.show', $this->proyecto))->assertOk()->assertSee(ReglasInicio::MENSAJE_CERRADO)->assertDontSee('Redactar el acta');
    $this->post(route('inicio.acta.store', $this->proyecto), Inicio::formularioDeActa())
        ->assertSessionHasErrors(['acta' => ReglasInicio::MENSAJE_CERRADO]);

    expect(ActaConstitucion::query()->count())->toBe(0);
});
