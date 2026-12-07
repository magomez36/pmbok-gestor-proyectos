<?php

use App\Models\Interesado;
use App\Models\Proyecto;
use App\Services\Inicio\CuadranteInteresado;
use App\Services\Inicio\MatrizPoderInteres;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 004, historia 4: agrupación de los interesados en la matriz de poder e interés (FR-012 a FR-014;
// research D-03, D-13).

function cuadrantesDe(array $matriz): array
{
    return array_map(fn (array $celda) => $celda['cuadrante'], $matriz);
}

it('devuelve los cuatro cuadrantes en el orden de la matriz clásica aunque estén vacíos', function () {
    $matriz = MatrizPoderInteres::agrupar(collect());

    expect(cuadrantesDe($matriz))->toBe([
        CuadranteInteresado::MantenerSatisfecho,
        CuadranteInteresado::GestionarDeCerca,
        CuadranteInteresado::Monitorear,
        CuadranteInteresado::MantenerInformado,
    ])->and(array_map(fn (array $celda) => count($celda['interesados']), $matriz))->toBe([0, 0, 0, 0]);
});

it('coloca cada interesado en su cuadrante, ordenados por nombre', function () {
    $proyecto = Proyecto::factory()->create();
    $crear = fn (string $nombre, int $poder, int $interes) => Interesado::factory()->create(['proyecto_id' => $proyecto->id, 'nombre' => $nombre, 'poder' => $poder, 'interes' => $interes]);
    $crear('Zoe', 5, 5);
    $crear('Ana', 3, 3);
    $crear('Beto', 4, 1);
    $crear('Carla', 1, 4);
    $crear('Dario', 2, 2);

    $matriz = MatrizPoderInteres::agrupar(Interesado::query()->get());
    $nombres = array_map(fn (array $celda) => $celda['interesados']->pluck('nombre')->all(), $matriz);

    expect($nombres)->toBe([['Beto'], ['Ana', 'Zoe'], ['Dario'], ['Carla']]);
});

it('mueve al interesado de cuadrante cuando cambian su poder o su interés', function () {
    $interesado = Interesado::factory()->create(['poder' => 5, 'interes' => 5]);
    $interesado->forceFill(['poder' => 2])->save();

    $matriz = MatrizPoderInteres::agrupar(collect([$interesado->fresh()]));

    expect(count($matriz[1]['interesados']))->toBe(0)
        ->and(count($matriz[3]['interesados']))->toBe(1);
});
