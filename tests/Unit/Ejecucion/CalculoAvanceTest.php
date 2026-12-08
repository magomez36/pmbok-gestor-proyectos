<?php

use App\Models\Enums\EstadoTarea;
use App\Models\Tarea;
use App\Services\Ejecucion\CalculoAvance;
use Carbon\CarbonImmutable;

// Spec 007, FR-008; research D-02: avance y fechas reales de una actividad a partir de sus tareas.

function tareaDeAvance(int $avance, EstadoTarea $estado, ?string $inicio = null, ?string $fin = null): Tarea
{
    return new Tarea([
        'porcentaje_avance' => $avance,
        'estado' => $estado,
        'inicio_real' => $inicio === null ? null : CarbonImmutable::parse($inicio, 'UTC'),
        'fin_real' => $fin === null ? null : CarbonImmutable::parse($fin, 'UTC'),
    ]);
}

it('deja una actividad sin tareas con avance 0 y sin fechas reales', function () {
    expect(CalculoAvance::de(collect()))->toBe(['porcentaje_avance' => 0, 'inicio_real' => null, 'fin_real' => null]);
});

it('toma la media redondeada y la primera fecha real de inicio', function () {
    $avance = CalculoAvance::de(collect([
        tareaDeAvance(100, EstadoTarea::Hecha, '2027-03-03', '2027-03-08'),
        tareaDeAvance(50, EstadoTarea::EnProgreso, '2027-03-02'),
        tareaDeAvance(0, EstadoTarea::PorHacer),
    ]));

    expect($avance['porcentaje_avance'])->toBe(50)
        ->and($avance['inicio_real']->toDateString())->toBe('2027-03-02')
        ->and($avance['fin_real'])->toBeNull();
});

it('redondea al entero más cercano', function () {
    expect(CalculoAvance::de(collect([tareaDeAvance(100, EstadoTarea::Hecha), tareaDeAvance(50, EstadoTarea::EnProgreso)]))['porcentaje_avance'])->toBe(75)
        ->and(CalculoAvance::de(collect([tareaDeAvance(33, EstadoTarea::EnProgreso), tareaDeAvance(34, EstadoTarea::EnProgreso)]))['porcentaje_avance'])->toBe(34);
});

it('da la última fecha real de fin cuando todas las tareas están hechas', function () {
    $avance = CalculoAvance::de(collect([
        tareaDeAvance(100, EstadoTarea::Hecha, '2027-03-01', '2027-03-09'),
        tareaDeAvance(100, EstadoTarea::Hecha, '2027-03-02', '2027-03-05'),
    ]));

    expect($avance['porcentaje_avance'])->toBe(100)
        ->and($avance['inicio_real']->toDateString())->toBe('2027-03-01')
        ->and($avance['fin_real']->toDateString())->toBe('2027-03-09');
});
