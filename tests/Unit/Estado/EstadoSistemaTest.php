<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\EstadoDependencia;
use App\Services\Estado\EstadoGlobal;
use App\Services\Estado\EstadoSistema;
use Carbon\CarbonImmutable;

function estadoCon(EstadoDependencia ...$dependencias): EstadoSistema
{
    return new EstadoSistema(
        aplicacion: 'Gestor de proyectos PMBOK',
        version: '0.1.0',
        commit: null,
        entorno: 'testing',
        comprobadoEn: CarbonImmutable::parse('2026-12-05 15:04:05', 'UTC'),
        dependencias: $dependencias,
    );
}

it('está operativo y responde 200 cuando todas las dependencias están operativas', function () {
    $estado = estadoCon(new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::Operativa, 3));

    expect($estado->estado())->toBe(EstadoGlobal::Operativo)
        ->and($estado->codigoHttp())->toBe(200);
});

it('está degradado y responde 503 cuando alguna dependencia no está disponible', function () {
    $estado = estadoCon(new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::NoDisponible, null));

    expect($estado->estado())->toBe(EstadoGlobal::Degradado)
        ->and($estado->codigoHttp())->toBe(503);
});

it('serializa según el contrato JSON con la fecha en UTC', function () {
    $estado = estadoCon(new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::Operativa, 3));

    expect($estado->toArray())->toBe([
        'aplicacion' => 'Gestor de proyectos PMBOK',
        'version' => '0.1.0',
        'commit' => null,
        'entorno' => 'testing',
        'comprobado_en' => '2026-12-05T15:04:05Z',
        'estado' => 'operativo',
        'dependencias' => [
            ['nombre' => 'base_datos', 'estado' => 'operativa', 'latencia_ms' => 3],
        ],
    ]);
});

it('abrevia el commit a 7 caracteres y lo deja nulo si no se conoce (spec 011)', function () {
    $conCommit = new EstadoSistema('PMBOK', '0.1.0', '9f4ef54c0e1d2a3b', 'production', CarbonImmutable::now('UTC'), []);

    expect($conCommit->commitCorto())->toBe('9f4ef54')
        ->and(estadoCon()->commitCorto())->toBeNull();
});

it('representa la latencia nula cuando la dependencia no responde', function () {
    $dependencia = new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::NoDisponible, null);

    expect($dependencia->estaOperativa())->toBeFalse()
        ->and($dependencia->toArray()['latencia_ms'])->toBeNull();
});

it('rechaza una latencia negativa', function () {
    new EstadoDependencia('base_datos', 'Base de datos', Disponibilidad::Operativa, -1);
})->throws(InvalidArgumentException::class);

it('ofrece textos en español para la página', function () {
    expect(EstadoGlobal::Operativo->etiqueta())->toBe('Operativo')
        ->and(EstadoGlobal::Degradado->etiqueta())->toBe('Degradado')
        ->and(Disponibilidad::Operativa->etiqueta())->toBe('Operativa')
        ->and(Disponibilidad::NoDisponible->etiqueta())->toBe('No disponible');
});
