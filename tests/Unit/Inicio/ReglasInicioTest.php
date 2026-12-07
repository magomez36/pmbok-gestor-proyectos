<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Services\Inicio\ReglasInicio;

// Spec 004: reglas del ciclo de vida para el acta y los interesados (FR-002, FR-008; research D-04, D-07).
// Los proyectos se construyen sin guardar: las reglas solo leen la fase y el estado.

function proyectoSinGuardar(?callable $estado = null): Proyecto
{
    $fabrica = Proyecto::factory()->state(['gerente_id' => 'gerente-de-prueba', 'codigo' => 'PRY-900']);

    return ($estado ? $estado($fabrica) : $fabrica)->make();
}

beforeEach(function () {
    $this->reglas = new ReglasInicio;
});

it('permite cambiar el acta y los interesados en Inicio, también en pausa', function (bool $enPausa) {
    $proyecto = proyectoSinGuardar($enPausa ? fn ($fabrica) => $fabrica->enPausa() : null);

    expect($this->reglas->impedimentoParaActa($proyecto))->toBeNull()
        ->and($this->reglas->impedimentoParaInteresados($proyecto))->toBeNull();
})->with([
    'en curso' => [false],
    'en pausa' => [true],
]);

it('impide cambiar el acta fuera de Inicio, pero no los interesados', function (Fase $fase) {
    $proyecto = proyectoSinGuardar(fn ($fabrica) => $fabrica->enFase($fase));

    expect($this->reglas->impedimentoParaActa($proyecto))
        ->toBe("El proyecto está en la fase de {$fase->etiqueta()}: el acta de constitución solo se puede cambiar en la fase de Inicio.")
        ->and($this->reglas->impedimentoParaInteresados($proyecto))->toBeNull();
})->with([Fase::Planificacion, Fase::Ejecucion, Fase::SeguimientoControl]);

it('impide cambiar el acta y los interesados de un proyecto cerrado', function () {
    $proyecto = proyectoSinGuardar(fn ($fabrica) => $fabrica->cerrado());

    expect($this->reglas->impedimentoParaActa($proyecto))->toBe(ReglasInicio::MENSAJE_CERRADO)
        ->and($this->reglas->impedimentoParaInteresados($proyecto))->toBe(ReglasInicio::MENSAJE_CERRADO);
});

it('dice si el acta se puede cambiar y si los interesados se pueden cambiar', function () {
    $enInicio = proyectoSinGuardar();
    $enEjecucion = proyectoSinGuardar(fn ($fabrica) => $fabrica->enFase(Fase::Ejecucion));

    expect($this->reglas->actaEditable($enInicio))->toBeTrue()
        ->and($this->reglas->actaEditable($enEjecucion))->toBeFalse()
        ->and($this->reglas->interesadosEditables($enEjecucion))->toBeTrue();
});
