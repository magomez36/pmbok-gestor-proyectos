<?php

use App\Models\Comunicacion;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\Fase;
use App\Models\Interesado;
use App\Models\Proyecto;
use App\Models\User;
use App\Services\Inicio\InteresadosService;
use App\Services\Inicio\ReglasInicio;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Inicio\Soporte\Inicio;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 3: pantallas del registro de interesados (FR-008 a FR-011, FR-015, FR-018;
// contracts/rutas-http.md → "Interesados").

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create(['name' => 'Ana Torres']);
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->create(['codigo' => 'PRY-100']);
    $this->actingAs($this->gerente);
});

function interesadoHttp(Proyecto $proyecto, array $cambios = []): Interesado
{
    return Interesado::factory()->create([
        'proyecto_id' => $proyecto->id, 'nombre' => 'Marta Ríos', 'cargo' => 'Directora de admisiones', 'poder' => 5, 'interes' => 4,
        'es_patrocinador' => false, ...$cambios,
    ]);
}

it('sin interesados muestra el estado vacío con la acción de registrar', function () {
    $this->get(route('inicio.interesados.index', $this->proyecto))
        ->assertOk()
        ->assertSee('Todavía no hay interesados registrados.')
        ->assertSee('Registrar interesado')
        ->assertSee('aria-label="Ciclo de vida de PRY-100', false)
        ->assertSee(route('inicio.acta.show', $this->proyecto), false);
});

it('el formulario pide los datos con poder e interés de 1 a 5 y la ayuda fija de los cuadrantes', function () {
    $html = $this->get(route('inicio.interesados.create', $this->proyecto))->assertOk()->getContent();

    expect($html)->toContain('Rol o cargo')
        ->and(substr_count($html, 'name="poder"'))->toBe(5)
        ->and(substr_count($html, 'name="interes"'))->toBe(5)
        ->and($html)->toContain('Cómo se clasifica en la matriz')
        ->and($html)->toContain('Gestionar de cerca:')
        ->and($html)->toContain('poder 3 o más e interés 3 o más')
        ->and(File::get(resource_path('views/inicio/interesados/_campos.blade.php')))->not->toContain('<script');
});

it('registra un interesado, lo muestra en el registro y completa el entregable', function () {
    $this->post(route('inicio.interesados.store', $this->proyecto), Inicio::formularioDeInteresado())
        ->assertRedirect(route('inicio.interesados.index', $this->proyecto))
        ->assertSessionHas('status', 'Interesado registrado.');

    $this->get(route('inicio.interesados.index', $this->proyecto))
        ->assertOk()
        ->assertSee('1 interesado, por nombre')
        ->assertSeeInOrder(['Marta Ríos', 'Directora de admisiones', 'Universidad', 'Interno', '5', '4', 'Gestionar de cerca']);

    expect(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_INTERESADOS))->toBeTrue();
});

it('la ficha muestra los datos, el cuadrante y su estrategia recomendada, con las acciones', function () {
    $interesado = interesadoHttp($this->proyecto, ['poder' => 4, 'interes' => 1]);

    $this->get(route('inicio.interesados.show', [$this->proyecto, $interesado->id]))
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSee('Marta Ríos')
        ->assertSee('Mantener satisfecho (poder alto · interés bajo)')
        ->assertSee('Editar el interesado')
        ->assertSee('Eliminar el interesado…');
});

it('edita un interesado con el formulario relleno', function () {
    $interesado = interesadoHttp($this->proyecto);

    $this->get(route('inicio.interesados.edit', [$this->proyecto, $interesado->id]))
        ->assertOk()
        ->assertSee('value="Marta Ríos"', false)
        ->assertSee('id="campo-poder-5"', false);

    $this->put(route('inicio.interesados.update', [$this->proyecto, $interesado->id]), Inicio::formularioDeInteresado(['poder' => '2']))
        ->assertRedirect(route('inicio.interesados.show', [$this->proyecto, $interesado->id]))
        ->assertSessionHas('status', 'Interesado actualizado.');

    expect($interesado->fresh()->poder)->toBe(2);
});

it('pide confirmación antes de eliminar y avisa cuando el registro vuelve a estar pendiente', function () {
    $this->post(route('inicio.interesados.store', $this->proyecto), Inicio::formularioDeInteresado());
    $interesado = Interesado::query()->sole();

    $this->get(route('inicio.interesados.confirmar-eliminacion', [$this->proyecto, $interesado->id]))
        ->assertOk()
        ->assertSee('¿Eliminar a Marta Ríos del registro de interesados?')
        ->assertSee('name="_method" value="DELETE"', false);

    $this->delete(route('inicio.interesados.destroy', [$this->proyecto, $interesado->id]))
        ->assertRedirect(route('inicio.interesados.index', $this->proyecto))
        ->assertSessionHas('status', 'Interesado eliminado. El registro de interesados vuelve a estar pendiente.');

    expect(Interesado::query()->count())->toBe(0)
        ->and(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_INTERESADOS))->toBeFalse();
});

it('no deja eliminar a un interesado que es audiencia de una comunicación', function () {
    $interesado = interesadoHttp($this->proyecto);
    Comunicacion::factory()->create(['proyecto_id' => $this->proyecto->id, 'interesado_ids' => [$interesado->id]]);
    $mensaje = 'No se puede eliminar: forma parte de la audiencia de 1 comunicación del plan. Quítalo antes de esa comunicación.';

    $this->get(route('inicio.interesados.confirmar-eliminacion', [$this->proyecto, $interesado->id]))
        ->assertRedirect(route('inicio.interesados.show', [$this->proyecto, $interesado->id]))
        ->assertSessionHasErrors(['interesado' => $mensaje]);
    $this->delete(route('inicio.interesados.destroy', [$this->proyecto, $interesado->id]))
        ->assertSessionHasErrors(['interesado' => $mensaje]);

    expect(Interesado::query()->count())->toBe(1);
});

it('pagina el registro de 20 en 20 ordenado por nombre', function () {
    foreach (range(1, 21) as $numero) {
        interesadoHttp($this->proyecto, ['nombre' => sprintf('Persona %02d', $numero)]);
    }

    $this->get(route('inicio.interesados.index', $this->proyecto))->assertSee('21 interesados, por nombre')->assertSee('Persona 20')->assertSee('Páginas del registro de interesados');
    $this->get(route('inicio.interesados.index', [$this->proyecto, 'page' => 2]))->assertSee('Persona 21');
});

it('en otras fases se siguen gestionando; con el proyecto cerrado, solo se consultan', function () {
    $interesado = interesadoHttp($this->proyecto);
    $this->proyecto->forceFill(['fase' => Fase::Ejecucion])->save();
    $this->get(route('inicio.interesados.index', $this->proyecto))->assertSee('Registrar interesado');

    $this->proyecto->forceFill(['fase' => Fase::Cierre, 'estado' => EstadoProyecto::Cerrado, 'cerrado_en' => now()])->save();

    $this->get(route('inicio.interesados.index', $this->proyecto))->assertOk()->assertSee(ReglasInicio::MENSAJE_CERRADO)->assertDontSee('Registrar interesado');
    $this->get(route('inicio.interesados.show', [$this->proyecto, $interesado->id]))->assertOk()->assertDontSee('Editar el interesado');
    $this->get(route('inicio.interesados.create', $this->proyecto))
        ->assertRedirect(route('inicio.interesados.index', $this->proyecto))
        ->assertSessionHasErrors(['interesado' => ReglasInicio::MENSAJE_CERRADO]);
    $this->delete(route('inicio.interesados.destroy', [$this->proyecto, $interesado->id]))
        ->assertSessionHasErrors(['interesado' => ReglasInicio::MENSAJE_CERRADO]);

    expect(Interesado::query()->count())->toBe(1);
});

it('cuenta el entregable por proyecto: un interesado de otro proyecto no completa el de este', function () {
    app(InteresadosService::class)->crear(Proyecto::factory()->paraGerente($this->gerente)->create(), [
        'nombre' => 'X', 'cargo' => 'Y', 'organizacion' => 'Z', 'correo' => null, 'es_interno' => true, 'poder' => 1, 'interes' => 1, 'estrategia' => 'E', 'es_patrocinador' => false,
    ]);

    expect(Inicio::entregableCompleto($this->proyecto, Inicio::CLAVE_INTERESADOS))->toBeFalse();
});

it('responde 404, no 500, a un identificador de interesado mal formado o inexistente', function (string $id) {
    $this->get(route('inicio.interesados.show', [$this->proyecto, $id]))->assertNotFound();
    $this->delete(route('inicio.interesados.destroy', [$this->proyecto, $id]))->assertNotFound();
})->with(['texto' => 'abc', 'casi un ObjectId' => '0123456789abcdef0123456z', 'ObjectId inexistente' => '0123456789abcdef01234567']);
