<?php

use App\Models\Enums\OrigenMedicion;
use App\Models\LineaBase;
use App\Models\MedicionKpi;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Support\Fechas;
use Database\Seeders\Acceso\UsuariosDePruebaSeeder;
use Database\Seeders\Portafolio\CatalogoInicialSeeder;
use Database\Seeders\Portafolio\ProyectosDemostracionSeeder;
use Tests\Feature\Control\Soporte\Escenario;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 008, historia 1: pantalla del valor ganado y mediciones guardadas (FR-001 a FR-004, FR-015, FR-018).

beforeEach(function () {
    $this->seed(CatalogoInicialSeeder::class);
    $this->e = new Escenario;
    $this->hoy = Fechas::ahora()->toDateString();
    $this->texto = fn (Proyecto $proyecto, array $consulta = []) => (string) str(html_entity_decode(strip_tags(
        $this->actingAs($proyecto->gerente)->get(route('control.valor-ganado.show', [$proyecto, ...$consulta]))->assertOk()->getContent(),
    )))->remove(['●', '▲', '■'])->squish();
    $this->guardar = fn (array $datos) => $this->actingAs($this->e->gerente)->post(route('control.valor-ganado.store', $this->e->proyecto), $datos);
});

it('muestra las medidas y los semáforos de los proyectos de demostración', function (string $codigo, array $contiene) {
    $this->seed([UsuariosDePruebaSeeder::class, ProyectosDemostracionSeeder::class]);
    $texto = ($this->texto)(Proyecto::query()->where('codigo', $codigo)->firstOrFail());

    foreach ($contiene as $fragmento) {
        expect($texto)->toContain($fragmento);
    }
})->with([
    'PRY-003' => ['PRY-003', ['(CPI) 0,82 Semáforo rojo', '(SPI) 0,93 Semáforo amarillo']],
    'PRY-004' => ['PRY-004', ['(CPI) 0,97 Semáforo verde', '(SPI) 0,89 Semáforo amarillo', 'Presupuesto a la conclusión (BAC) $ 200.000,00']],
]);

it('muestra "Sin datos" en lo que no se puede calcular', function () {
    // BAC 10 000; PV 8 000 (las dos actividades pasadas); EV 6 000; sin costo real.
    expect(($this->texto)($this->e->proyecto))->toContain('Valor planificado (PV) $ 8.000,00')
        ->toContain('Valor ganado (EV) $ 6.000,00')
        ->toContain('(CPI) Sin datos')
        ->toContain('(SPI) 0,75 Semáforo rojo')
        ->toContain('Estimación a la conclusión (EAC) Sin datos');
});

it('avisa de que el avance es el actual si el corte no es hoy', function () {
    expect(($this->texto)($this->e->proyecto, ['corte' => '2026-01-31']))->toContain('Valor planificado (PV) $ 4.000,00')->toContain('El avance es el actual')
        ->and(($this->texto)($this->e->proyecto))->not->toContain('El avance es el actual');
});

it('explica que faltan las líneas base', function () {
    LineaBase::query()->delete();

    expect(($this->texto)($this->e->proyecto))->toContain('El proyecto todavía no tiene líneas base')->not->toContain('(CPI)')->not->toContain('Guardar la medición');
    ($this->guardar)(['corte' => $this->hoy])->assertSessionHasErrors('corte');
});

it('guarda la medición, la muestra en el historial y completa los entregables', function () {
    ($this->guardar)(['corte' => $this->hoy])->assertRedirect(route('control.valor-ganado.show', [$this->e->proyecto, 'corte' => $this->hoy]))->assertSessionHas('status');

    $spi = MedicionKpi::query()->where('proyecto_id', $this->e->proyecto->id)->where('indicador', 'spi')->sole();
    expect([$spi->valor, $spi->origen, $spi->fecha_corte->toDateString()])->toBe([0.75, OrigenMedicion::Calculado, $this->hoy])
        ->and(MedicionKpi::query()->whereIn('indicador', ['cpi', 'satisfaccion_sponsor'])->count())->toBe(0)
        ->and($this->e->entregable('control.valor_ganado'))->toBeTrue()
        // Sin solicitudes de cambio pendientes, este también se cumple (research D-08).
        ->and($this->e->entregable('control.control_cambios'))->toBeTrue()
        ->and(RegistroAuditoria::query()->where('accion', 'control.medicion.guardada')->count())->toBe(1)
        ->and(($this->texto)($this->e->proyecto))->toContain(Fechas::ahora()->format('d/m/Y').' Sin datos 0,75');
});

it('sustituye la medición de la misma fecha', function () {
    ($this->guardar)(['corte' => $this->hoy]);
    $this->e->enCurso->update(['porcentaje_avance' => 100]);
    ($this->guardar)(['corte' => $this->hoy]);

    expect(MedicionKpi::query()->where('indicador', 'spi')->sole()->valor)->toBe(1.0);
});

it('no deja un valor antiguo de la misma fecha que ya no se puede calcular', function () {
    MedicionKpi::factory()->create(['proyecto_id' => $this->e->proyecto->id, 'indicador' => 'cpi', 'fecha_corte' => $this->hoy, 'valor' => 1.2, 'origen' => OrigenMedicion::Calculado]);
    ($this->guardar)(['corte' => $this->hoy]);

    expect(MedicionKpi::query()->where('indicador', 'cpi')->count())->toBe(0);
});

it('rechaza un corte futuro o mal escrito', function (string $corte) {
    ($this->guardar)(['corte' => $corte])->assertSessionHasErrors('corte');
    $this->get(route('control.valor-ganado.show', [$this->e->proyecto, 'corte' => $corte]))
        ->assertRedirect(route('control.valor-ganado.show', $this->e->proyecto))->assertSessionHasErrors('corte');
})->with(['futuro' => ['2099-01-01'], 'texto' => ['ayer']]);
