<?php

use App\Models\Enums\DominioDesempeno;
use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\EstadoActa;
use App\Models\Enums\EstadoEntregableProducto;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\EstadoTarea;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use App\Models\Enums\OrigenMedicion;
use App\Models\Enums\PerspectivaCmi;
use App\Models\Enums\PrioridadIncidente;
use App\Models\Enums\RolRaci;
use App\Models\Enums\SentidoIndicador;
use App\Models\Enums\TipoDependencia;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\Enums\TipoLineaBase;
use App\Models\Enums\TipoTransicion;
use App\Models\Enums\UnidadIndicador;

// Spec 003: todos los enums de los contratos tienen una etiqueta en español para mostrarla en las
// pantallas de las specs 004 a 012 (data-model.md → "Enums").

it('da a cada caso una etiqueta en español, distinta de las demás', function (string $enum) {
    $etiquetas = array_map(fn (BackedEnum $caso) => $caso->etiqueta(), $enum::cases());

    expect($etiquetas)->each->toBeString()->not->toBeEmpty()
        ->and(array_unique($etiquetas))->toHaveCount(count($enum::cases()));

    foreach ($enum::cases() as $caso) {
        expect(mb_substr($caso->etiqueta(), 0, 1))->toBe(mb_strtoupper(mb_substr($caso->etiqueta(), 0, 1)));
    }
})->with([
    DominioDesempeno::class, EnfoqueDesarrollo::class, EstadoActa::class, EstadoEntregableProducto::class,
    EstadoIncidente::class, EstadoProyecto::class, EstadoRiesgo::class, EstadoSolicitudCambio::class,
    EstadoTarea::class, EstrategiaRiesgo::class, Fase::class, ModoCumplimiento::class, OrigenMedicion::class,
    PerspectivaCmi::class, PrioridadIncidente::class, RolRaci::class, SentidoIndicador::class,
    TipoDependencia::class, TipoElementoAlcance::class, TipoLineaBase::class, TipoTransicion::class,
    UnidadIndicador::class,
]);
