<?php

use App\Models\Enums\Fase;
use App\Models\MiembroEquipo;
use App\Models\Proyecto;
use App\Models\Riesgo;
use App\Models\User;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 006, historia 6: pantallas del registro de riesgos (FR-022; contracts/rutas-http.md → riesgos).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->gerente = User::factory()->gerente()->create();
    $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::Planificacion)->create();
    $this->actingAs($this->gerente);
});

it('muestra el estado vacío y pide antes el equipo si no hay', function () {
    $this->get(route('planificacion.riesgos.index', $this->proyecto))
        ->assertOk()
        ->assertSeeText('Todavía no hay riesgos registrados.')
        ->assertSeeText('Cada riesgo necesita un responsable del equipo');

    $this->get(route('planificacion.riesgos.create', $this->proyecto))
        ->assertRedirect(route('planificacion.riesgos.index', $this->proyecto))
        ->assertSessionHasErrors(['planificacion' => 'Registra antes al equipo del proyecto: cada riesgo necesita un responsable.']);
});

it('lista los riesgos por severidad con el nivel en texto y el recuento por nivel', function () {
    $ana = MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id, 'nombre' => 'Ana Ruiz']);
    Riesgo::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'R-01', 'probabilidad' => 2, 'impacto' => 2, 'severidad' => 4, 'responsable_miembro_id' => $ana->id]);
    Riesgo::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'R-02', 'probabilidad' => 4, 'impacto' => 5, 'severidad' => 20, 'responsable_miembro_id' => $ana->id, 'tipo' => 'tecnico']);

    $this->get(route('planificacion.riesgos.index', $this->proyecto))
        ->assertOk()
        ->assertSeeTextInOrder(['1 alta', '0 medias', '1 baja'])
        ->assertSeeTextInOrder(['R-02', 'Técnico', '20', 'Alta', 'R-01', '4', 'Baja'])
        ->assertSeeText('Ana Ruiz')
        ->assertSeeText('2 riesgos, de mayor a menor severidad');
});

it('ofrece eliminar un riesgo sin seguimiento y explica por qué no uno con seguimiento', function () {
    $sin = Riesgo::factory()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'R-01']);
    $con = Riesgo::factory()->materializado()->create(['proyecto_id' => $this->proyecto->id, 'codigo' => 'R-02']);
    MiembroEquipo::factory()->create(['proyecto_id' => $this->proyecto->id]);

    $this->get(route('planificacion.riesgos.edit', [$this->proyecto, $sin->id]))->assertOk()->assertSeeText('Sí, eliminar el riesgo');
    $this->get(route('planificacion.riesgos.edit', [$this->proyecto, $con->id]))->assertOk()->assertSeeText('ya tiene seguimiento en Seguimiento y control');
});
