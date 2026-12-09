<?php

use App\Http\Requests\Cierre\GuardarInformeRequest;
use App\Models\CostoReal;
use App\Models\Enums\Fase;
use App\Models\InformeCierre;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\Feature\Cierre\Soporte\Cierre;
use Tests\Feature\Ejecucion\Soporte\Ejecucion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 009, historia 2; FR-006 a FR-008; contracts/rutas-http.md → informe.

beforeEach(function () {
    Ejecucion::fijarHora();
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Gina Torres']);
    ['proyecto' => $this->proyecto, 'partes' => $partes] = Cierre::proyecto($this->gerente);
    Cierre::terminarTrabajo($partes);
    CostoReal::factory()->create(['proyecto_id' => $this->proyecto->id, 'monto_centavos' => 2_500_000, 'tarea_id' => null]);
});

it('muestra la comparación calculada en texto aunque todavía no haya informe', function () {
    $this->actingAs($this->gerente)->get(route('cierre.informe.show', $this->proyecto))
        ->assertOk()
        ->assertSee('Todavía no hay informe final')
        ->assertSee('Redactar el informe')
        ->assertSee('1 de 1 elementos terminados')
        ->assertSee('3 días de retraso')
        ->assertSee('1 de 1 hitos cumplidos')
        ->assertSee('$ 30.000,00', false)
        ->assertSee('$ 25.000,00', false)
        ->assertSee('1,20')
        ->assertSee('0 de 2 criterios cumplidos')
        ->assertSee('Disponibilidad del sistema');
});

it('guarda el informe desde el formulario y lo muestra', function () {
    $this->actingAs($this->gerente)->get(route('cierre.informe.edit', $this->proyecto))
        ->assertOk()->assertSee('name="resumen"', false)->assertSee('name="criterios_cumplidos[]"', false);

    $this->put(route('cierre.informe.update', $this->proyecto), Cierre::informe())
        ->assertRedirect(route('cierre.informe.show', $this->proyecto))
        ->assertSessionHas('status', 'Informe final guardado.');

    $this->get(route('cierre.informe.show', $this->proyecto))
        ->assertSee('El portal se entregó con todo el alcance y dentro del presupuesto.')
        ->assertSee('Tres días de retraso en Desarrollo.')
        ->assertSee('1 de 2 criterios cumplidos')
        ->assertSee('Aprobar el informe');
});

it('muestra los errores del formulario junto al campo', function () {
    $this->actingAs($this->gerente)->from(route('cierre.informe.edit', $this->proyecto))
        ->put(route('cierre.informe.update', $this->proyecto), Cierre::informe(['resumen' => '', 'comentario_costo' => str_repeat('a', 1001), 'criterios_cumplidos' => ['7']]))
        ->assertRedirect(route('cierre.informe.edit', $this->proyecto))
        ->assertSessionHasErrors(['resumen', 'comentario_costo', 'criterios_cumplidos.0'])
        ->assertSessionHasInput('conclusiones', 'Repetir la planificación por paquetes de trabajo.');
});

it('valida las conclusiones y la longitud del resumen y las conclusiones', function (array $datos, array $errores) {
    $this->actingAs($this->gerente)->from(route('cierre.informe.edit', $this->proyecto))
        ->put(route('cierre.informe.update', $this->proyecto), Cierre::informe($datos))
        ->assertSessionHasErrors($errores);
})->with([
    'conclusiones vacías' => [['conclusiones' => ''], ['conclusiones']],
    'más de 2000 caracteres' => [['resumen' => str_repeat('a', 2001), 'conclusiones' => str_repeat('b', 2001)], ['resumen', 'conclusiones']],
]);

it('acepta el resumen y las conclusiones de 2000 caracteres', function () {
    $this->actingAs($this->gerente)->put(route('cierre.informe.update', $this->proyecto), Cierre::informe(['resumen' => str_repeat('a', 2000), 'conclusiones' => str_repeat('b', 2000)]))
        ->assertSessionHasNoErrors();
});

it('aprueba y reabre el informe', function () {
    $this->actingAs($this->gerente)->put(route('cierre.informe.update', $this->proyecto), Cierre::informe());

    $this->post(route('cierre.informe.aprobar', $this->proyecto))
        ->assertRedirect(route('cierre.informe.show', $this->proyecto))
        ->assertSessionHas('status', 'Informe final aprobado.');

    $this->get(route('cierre.informe.show', $this->proyecto))
        ->assertSee('Aprobado por Gina Torres')
        ->assertSee('Reabrir el informe')
        ->assertDontSee('Editar el informe');

    $this->get(route('cierre.informe.edit', $this->proyecto))
        ->assertRedirect(route('cierre.informe.show', $this->proyecto))
        ->assertSessionHasErrors('cierre');

    $this->delete(route('cierre.informe.reabrir', $this->proyecto))
        ->assertRedirect(route('cierre.informe.show', $this->proyecto))
        ->assertSessionHas('status', 'Informe final reabierto: ya se puede corregir.');

    expect(InformeCierre::query()->sole()->aprobado_en)->toBeNull();
});

it('avisa si se aprueba sin haber guardado el informe', function () {
    $this->actingAs($this->gerente)->post(route('cierre.informe.aprobar', $this->proyecto))
        ->assertRedirect(route('cierre.informe.show', $this->proyecto))
        ->assertSessionHasErrors(['cierre' => 'Guarda el informe final antes de aprobarlo.']);
});

it('queda en solo lectura fuera de la fase de Cierre', function () {
    ['proyecto' => $proyecto] = Cierre::proyecto($this->gerente, Fase::SeguimientoControl, 'PRY-903');

    $this->actingAs($this->gerente)->get(route('cierre.informe.show', $proyecto))
        ->assertOk()->assertSee('Solo lectura')->assertDontSee('Redactar el informe');

    $this->get(route('cierre.informe.edit', $proyecto))->assertRedirect(route('cierre.informe.show', $proyecto));
    $this->put(route('cierre.informe.update', $proyecto), Cierre::informe())->assertSessionHasErrors('cierre');
});

it('valida los criterios de calidad contra los del plan', function () {
    $request = GuardarInformeRequest::create('/', 'PUT', Cierre::informe(['criterios_cumplidos' => ['0', '1']]));
    $request->setRouteResolver(fn () => tap(new Route('PUT', '/', []), fn ($r) => $r->bind($request)->setParameter('proyecto', $this->proyecto)));

    expect(Validator::make($request->all(), $request->rules())->passes())->toBeTrue();
});

it('muestra bien un informe guardado solo con las claves del contrato de la 003', function () {
    InformeCierre::query()->create([
        'proyecto_id' => $this->proyecto->id,
        'resumen' => 'Resumen sembrado.',
        'conclusiones' => 'Conclusiones sembradas.',
        'comparacion' => [
            'alcance' => ['planificado' => '4 elementos', 'real' => '4 elementos', 'comentario' => 'Todo entregado.'],
            'cronograma' => ['fin_planificado' => '2027-04-10', 'fin_real' => '2027-04-12', 'comentario' => 'Casi en plazo.'],
            'costo' => ['bac_centavos' => 3_000_000, 'ac_centavos' => 2_970_000, 'comentario' => 'Bajo presupuesto.'],
            'calidad' => ['criterios_cumplidos' => 3, 'criterios_totales' => 3, 'comentario' => 'Cumplidos.'],
        ],
        'aprobado_en' => now(),
        'aprobado_por' => ['id' => null, 'nombre' => 'Sistema'],
    ]);

    $this->actingAs($this->gerente)->get(route('cierre.informe.show', $this->proyecto))
        ->assertOk()
        ->assertSeeText('2 días de retraso')
        ->assertSeeText('3 de 3 criterios cumplidos')
        ->assertDontSeeText('hitos cumplidos')
        ->assertDontSeeText('El plan del proyecto no tiene criterios de calidad.');
});
