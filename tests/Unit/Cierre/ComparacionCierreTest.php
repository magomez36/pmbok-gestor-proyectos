<?php

use App\Contracts\Indicadores\ValorGanado;
use App\Services\Cierre\ComparacionCierre;
use Carbon\CarbonImmutable;

// Spec 009, FR-006; data-model.md → InformeCierre.comparacion; research D-03, D-07.

function actividadDeCierre(string $id, ?string $elemento, int $avance = 100, ?string $finReal = null, bool $hito = false, ?string $cumplido = null): array
{
    return ['id' => $id, 'elemento_alcance_id' => $elemento, 'es_hito' => $hito, 'porcentaje_avance' => $avance, 'fin_real' => $finReal, 'hito_cumplido_en' => $cumplido];
}

$elementos = [
    ['id' => 'e1', 'codigo' => '1', 'nombre' => 'Portal', 'tipo' => 'entregable'],
    ['id' => 'e11', 'codigo' => '1.1', 'nombre' => 'Formularios', 'tipo' => 'paquete_trabajo'],
    ['id' => 'e12', 'codigo' => '1.2', 'nombre' => 'Informes', 'tipo' => 'paquete_trabajo'],
    ['id' => 'e2', 'codigo' => '2', 'nombre' => 'Capacitación', 'tipo' => 'entregable'],
];

it('cuenta los elementos finales y los terminados del alcance', function () use ($elementos) {
    $actividades = [
        actividadDeCierre('a1', 'e11', 100),
        actividadDeCierre('a2', 'e11', 100),
        actividadDeCierre('a3', 'e12', 60),
        actividadDeCierre('h1', 'e2', 0, hito: true),
    ];

    expect(ComparacionCierre::alcance($elementos, ['e1'], $actividades))->toBe([
        'planificado' => '3 elementos',
        'real' => '1 de 3 elementos terminados',
        'elementos_planificados' => 3,
        'elementos_terminados' => 1,
        'sin_terminar' => ['1.2 Informes', '2 Capacitación'],
        'sin_linea_base' => false,
    ]);
});

it('indica que no hay línea base de alcance', function () {
    expect(ComparacionCierre::alcance(null, [], []))->toMatchArray([
        'planificado' => 'Sin línea base de alcance', 'real' => 'Sin línea base de alcance', 'elementos_planificados' => 0, 'sin_linea_base' => true,
    ]);
});

it('compara el fin planificado con el real y cuenta los hitos cumplidos', function () {
    $base = [
        ['id' => 'a1', 'nombre' => 'Análisis', 'inicio' => '2027-03-01', 'fin' => '2027-03-10', 'es_hito' => false, 'valor_planificado_centavos' => 1],
        ['id' => 'a2', 'nombre' => 'Desarrollo', 'inicio' => '2027-03-11', 'fin' => '2027-04-09', 'es_hito' => false, 'valor_planificado_centavos' => 1],
        ['id' => 'h1', 'nombre' => 'Hito', 'inicio' => '2027-04-09', 'fin' => '2027-04-09', 'es_hito' => true, 'valor_planificado_centavos' => 0],
        ['id' => 'h2', 'nombre' => 'Hito 2', 'inicio' => '2027-04-09', 'fin' => '2027-04-09', 'es_hito' => true, 'valor_planificado_centavos' => 0],
    ];
    $actividades = [
        actividadDeCierre('a1', null, 100, '2027-03-10'),
        actividadDeCierre('a2', null, 100, '2027-04-12'),
        actividadDeCierre('h1', null, 0, hito: true, cumplido: '2027-04-12'),
        actividadDeCierre('h2', null, 0, hito: true),
    ];

    expect(ComparacionCierre::cronograma($base, $actividades))->toBe([
        'fin_planificado' => '2027-04-09',
        'fin_real' => '2027-04-12',
        'diferencia_dias' => 3,
        'hitos_planificados' => 2,
        'hitos_cumplidos' => 1,
        'sin_linea_base' => false,
    ]);
});

it('deja el fin real sin fecha mientras haya actividades sin terminar', function () {
    $base = [['id' => 'a1', 'nombre' => 'Análisis', 'inicio' => '2027-03-01', 'fin' => '2027-03-10', 'es_hito' => false, 'valor_planificado_centavos' => 1]];

    expect(ComparacionCierre::cronograma($base, [actividadDeCierre('a1', null, 50), actividadDeCierre('a2', null, 100, '2027-03-08')]))
        ->toMatchArray(['fin_planificado' => '2027-03-10', 'fin_real' => null, 'diferencia_dias' => null])
        ->and(ComparacionCierre::cronograma($base, [actividadDeCierre('a1', null, 100, '2027-03-08')]))
        ->toMatchArray(['fin_real' => '2027-03-08', 'diferencia_dias' => -2])
        ->and(ComparacionCierre::cronograma(null, []))
        ->toMatchArray(['fin_planificado' => null, 'fin_real' => null, 'hitos_planificados' => 0, 'sin_linea_base' => true]);
});

it('toma el costo y los indicadores finales del valor ganado', function () {
    $valor = new ValorGanado(CarbonImmutable::parse('2027-03-15', 'UTC'), 3_000_000, 2_800_000, 3_000_000, 2_500_000, 500_000, 200_000, 1.2, 1.0714, 2_500_000, 0, 500_000);

    expect(ComparacionCierre::costo($valor))->toBe([
        'bac_centavos' => 3_000_000,
        'ac_centavos' => 2_500_000,
        'fecha_corte' => '2027-03-15',
        'pv_centavos' => 2_800_000,
        'ev_centavos' => 3_000_000,
        'cpi' => 1.2,
        'spi' => 1.0714,
        'eac_centavos' => 2_500_000,
    ]);
});

it('cuenta los criterios de calidad cumplidos según la evaluación del gerente', function () {
    $criterios = [
        ['descripcion' => 'Disponibilidad', 'metrica' => 'Tiempo en línea', 'objetivo' => '99 %'],
        ['descripcion' => 'Defectos', 'metrica' => 'Críticos', 'objetivo' => '0'],
    ];

    expect(ComparacionCierre::calidad($criterios, [1]))->toBe([
        'criterios_cumplidos' => 1,
        'criterios_totales' => 2,
        'criterios' => [
            ['descripcion' => 'Disponibilidad', 'objetivo' => '99 %', 'cumplido' => false],
            ['descripcion' => 'Defectos', 'objetivo' => '0', 'cumplido' => true],
        ],
    ])->and(ComparacionCierre::calidad([], []))->toMatchArray(['criterios_cumplidos' => 0, 'criterios_totales' => 0]);
});

it('expresa una diferencia de días en texto', function (?int $dias, string $texto) {
    expect(ComparacionCierre::textoDiferencia($dias))->toBe($texto);
})->with([
    [3, '3 días de retraso'],
    [1, '1 día de retraso'],
    [-2, '2 días de adelanto'],
    [0, 'En la fecha planificada'],
    [null, 'Sin terminar'],
]);
