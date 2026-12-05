<?php

use App\Services\Estado\Disponibilidad;
use App\Services\Estado\EstadoDependencia;
use App\Services\Estado\EstadoGlobal;
use App\Services\Estado\EstadoSistemaService;
use App\Services\Estado\VerificadorBaseDatos;
use Carbon\CarbonImmutable;

function verificadorFalso(Disponibilidad $disponibilidad, ?int $latencia): VerificadorBaseDatos
{
    return new class($disponibilidad, $latencia) implements VerificadorBaseDatos
    {
        public function __construct(private Disponibilidad $disponibilidad, private ?int $latencia) {}

        public function verificar(): EstadoDependencia
        {
            return new EstadoDependencia('base_datos', 'Base de datos', $this->disponibilidad, $this->latencia);
        }
    };
}

beforeEach(function () {
    config(['app.name' => 'Gestor de proyectos PMBOK', 'app.version' => '0.1.0', 'app.env' => 'testing']);
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-05 15:04:05', 'UTC'));
});

afterEach(fn () => CarbonImmutable::setTestNow());

it('compone el estado con los datos de la configuración y el momento actual en UTC', function () {
    $estado = (new EstadoSistemaService(verificadorFalso(Disponibilidad::Operativa, 4)))->comprobar();

    expect($estado->aplicacion)->toBe('Gestor de proyectos PMBOK')
        ->and($estado->version)->toBe('0.1.0')
        ->and($estado->entorno)->toBe('testing')
        ->and($estado->comprobadoEn->toIso8601ZuluString())->toBe('2026-12-05T15:04:05Z')
        ->and($estado->comprobadoEn->getTimezone()->getName())->toBe('UTC');
});

it('está operativo cuando la base de datos responde', function () {
    $estado = (new EstadoSistemaService(verificadorFalso(Disponibilidad::Operativa, 4)))->comprobar();

    expect($estado->estado())->toBe(EstadoGlobal::Operativo)
        ->and($estado->dependencias)->toHaveCount(1)
        ->and($estado->dependencias[0]->latenciaMs)->toBe(4);
});

it('está degradado cuando la base de datos no responde', function () {
    $estado = (new EstadoSistemaService(verificadorFalso(Disponibilidad::NoDisponible, null)))->comprobar();

    expect($estado->estado())->toBe(EstadoGlobal::Degradado)
        ->and($estado->codigoHttp())->toBe(503);
});

it('lee la versión del archivo VERSION en config/app.php', function () {
    $configuracion = require config_path('app.php');

    expect($configuracion['version'])->toBe(trim((string) file_get_contents(base_path('VERSION'))))
        ->and($configuracion['version'])->toMatch('/^\d+\.\d+\.\d+$/');
});
