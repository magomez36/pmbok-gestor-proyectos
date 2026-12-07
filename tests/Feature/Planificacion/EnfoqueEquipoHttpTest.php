<?php

use App\Models\Actividad;
use App\Models\Enums\Fase;
use App\Models\MiembroEquipo;
use App\Models\PlanProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Feature\Planificacion\Soporte\Planificacion;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 1 y FR-030/FR-031: pantallas del resumen, el enfoque y el equipo (contracts/rutas-http.md).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create(['codigo' => 'PRY-603', 'nombre' => 'Portal de admisiones']);
    $this->actingAs($this->gerente);
});

describe('resumen', function () {
    it('muestra el indicador del ciclo de vida, la navegación y los nueve entregables pendientes con su motivo', function () {
        $this->get(route('planificacion.resumen', $this->proyecto))
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('aria-label="Ciclo de vida de', false)
            ->assertSee('aria-label="Fase de Planificación"', false)
            ->assertSeeText('Enfoque de desarrollo elegido')
            ->assertSeeText('Líneas base de alcance, cronograma y costo aprobadas')
            ->assertSeeText('Falta elegir el enfoque de desarrollo.')
            ->assertSeeText('0 de 9 entregables de la Planificación completos.');
    });
});

describe('enfoque', function () {
    it('ofrece el formulario en Planificación', function () {
        $this->get(route('planificacion.enfoque.edit', $this->proyecto))
            ->assertOk()
            ->assertSee('name="enfoque"', false)
            ->assertSeeText('Predictivo')
            ->assertSeeText('Guardar el enfoque');
    });

    it('lo muestra en modo lectura con el motivo fuera de Planificación', function () {
        $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Ejecucion)->create();
        PlanProyecto::factory()->create(['proyecto_id' => $proyecto->id, 'justificacion_enfoque' => 'Normativa estable.']);

        $this->get(route('planificacion.enfoque.edit', $proyecto))
            ->assertOk()
            ->assertSeeText('Solo lectura')
            ->assertSeeText('solo se cambian en la fase de Planificación')
            ->assertSeeText('Normativa estable.')
            ->assertDontSeeText('Guardar el enfoque');
    });

    it('rechaza el envío fuera de Planificación con el motivo', function () {
        $proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Inicio)->create();

        $this->put(route('planificacion.enfoque.update', $proyecto), ['enfoque' => 'agil', 'justificacion_enfoque' => 'x'])
            ->assertRedirect(route('planificacion.enfoque.edit', $proyecto))
            ->assertSessionHasErrors('planificacion');
    });
});

describe('equipo', function () {
    it('muestra el estado vacío', function () {
        $this->get(route('planificacion.equipo.index', $this->proyecto))
            ->assertOk()
            ->assertSeeText('Todavía no hay miembros en el equipo.')
            ->assertSeeText('Registrar el primer miembro');
    });

    it('lista los miembros con sus datos y las fechas tal como se escribieron', function () {
        MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Ana Ruiz', 'rol' => 'Analista', 'dedicacion_porcentaje' => 50, 'costo_hora_centavos' => 2550, 'fecha_alta' => CarbonImmutable::parse('2027-03-01', 'UTC'), 'fecha_baja' => null]);

        $this->get(route('planificacion.equipo.index', $this->proyecto))
            ->assertOk()
            ->assertSeeText('1 miembro del equipo')
            ->assertSeeText('Ana Ruiz')
            ->assertSeeText('50 %')
            ->assertSeeText('$ 25,50')
            ->assertSeeText('01/03/2027');
    });

    it('registra un miembro y vuelve a la lista con el aviso', function () {
        $this->post(route('planificacion.equipo.store', $this->proyecto), Planificacion::formularioDeMiembro())
            ->assertRedirect(route('planificacion.equipo.index', $this->proyecto))
            ->assertSessionHas('status', 'Miembro del equipo registrado.');
    });

    it('edita un miembro y ofrece eliminarlo con un diálogo de confirmación si no tiene referencias', function () {
        $miembro = MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Ana Ruiz']);

        $this->get(route('planificacion.equipo.edit', [$this->proyecto, $miembro->id]))
            ->assertOk()
            ->assertSee('value="Ana Ruiz"', false)
            ->assertSee('<dialog', false)
            ->assertSeeText('Sí, eliminar al miembro');

        $this->put(route('planificacion.equipo.update', [$this->proyecto, $miembro->id]), Planificacion::formularioDeMiembro(['nombre' => 'Ana María Ruiz']))
            ->assertRedirect(route('planificacion.equipo.index', $this->proyecto));

        $this->delete(route('planificacion.equipo.destroy', [$this->proyecto, $miembro->id]))
            ->assertRedirect(route('planificacion.equipo.index', $this->proyecto))
            ->assertSessionHas('status', 'Miembro del equipo eliminado.');

        expect(MiembroEquipo::query()->count())->toBe(0);
    });

    it('explica por qué no se puede eliminar un miembro con referencias', function () {
        $miembro = MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id]);
        Actividad::factory()->create(['proyecto_id' => $this->proyecto->id, 'responsable_miembro_id' => $miembro->id]);

        $this->get(route('planificacion.equipo.edit', [$this->proyecto, $miembro->id]))
            ->assertOk()
            ->assertSeeText('Registra su fecha de baja en su lugar.')
            ->assertDontSee('<dialog', false);

        $this->delete(route('planificacion.equipo.destroy', [$this->proyecto, $miembro->id]))
            ->assertRedirect(route('planificacion.equipo.edit', [$this->proyecto, $miembro->id]))
            ->assertSessionHasErrors('miembro');
    });

    it('responde 404 a un miembro de otro proyecto', function () {
        $ajeno = MiembroEquipo::factory()->create();

        $this->get(route('planificacion.equipo.edit', [$this->proyecto, $ajeno->id]))->assertNotFound();
    });

    it('no ofrece acciones con el proyecto cerrado', function () {
        $cerrado = Proyecto::factory()->paraGerente($this->gerente)->cerrado()->create();

        $this->get(route('planificacion.equipo.index', $cerrado))
            ->assertOk()
            ->assertSeeText('El proyecto está cerrado: la planificación solo se puede consultar.')
            ->assertDontSeeText('Registrar el primer miembro');

        $this->get(route('planificacion.equipo.create', $cerrado))
            ->assertRedirect(route('planificacion.equipo.index', $cerrado))
            ->assertSessionHasErrors('planificacion');
    });
});
