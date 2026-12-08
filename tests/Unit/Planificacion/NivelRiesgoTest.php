<?php

use App\Services\Planificacion\NivelRiesgo;

// Spec 006, FR-021, SC-004; research D-03: nivel de la severidad (probabilidad × impacto) en las 25 combinaciones.

it('clasifica las 25 combinaciones de probabilidad e impacto', function (int $probabilidad, int $impacto) {
    $severidad = $probabilidad * $impacto;
    $esperado = match (true) {
        $severidad >= 15 => NivelRiesgo::Alta,
        $severidad >= 8 => NivelRiesgo::Media,
        default => NivelRiesgo::Baja,
    };

    expect(NivelRiesgo::deSeveridad($severidad))->toBe($esperado);
})->with(fn () => collect(range(1, 5))->crossJoin(range(1, 5))->all());

it('pone los límites exactos de cada nivel', function () {
    expect(NivelRiesgo::deSeveridad(1))->toBe(NivelRiesgo::Baja)
        ->and(NivelRiesgo::deSeveridad(6))->toBe(NivelRiesgo::Baja)
        ->and(NivelRiesgo::deSeveridad(8))->toBe(NivelRiesgo::Media)
        ->and(NivelRiesgo::deSeveridad(12))->toBe(NivelRiesgo::Media)
        ->and(NivelRiesgo::deSeveridad(15))->toBe(NivelRiesgo::Alta)
        ->and(NivelRiesgo::deSeveridad(25))->toBe(NivelRiesgo::Alta);
});

it('tiene etiqueta e insignia para cada nivel', function () {
    expect(NivelRiesgo::Alta->etiqueta())->toBe('Alta')
        ->and(NivelRiesgo::Media->etiqueta())->toBe('Media')
        ->and(NivelRiesgo::Baja->etiqueta())->toBe('Baja')
        ->and(NivelRiesgo::Alta->insignia())->toBe('error')
        ->and(NivelRiesgo::Media->insignia())->toBe('advertencia')
        ->and(NivelRiesgo::Baja->insignia())->toBe('neutro');
});
