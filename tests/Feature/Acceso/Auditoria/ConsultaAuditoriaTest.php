<?php

use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Services\Acceso\Auditoria\ConsultaAuditoria;
use App\Services\Acceso\Auditoria\FiltrosAuditoria;
use Carbon\CarbonImmutable;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

beforeEach(function () {
    $this->ana = User::factory()->create(['name' => 'Ana Torres']);
    $this->consulta = app(ConsultaAuditoria::class);

    // Fechas en UTC; Guayaquil es UTC-5.
    $entradas = [
        ['2026-12-01 04:59:00', 'acceso.sesion.iniciada', 'Inicio de sesión', $this->ana, 'Usuario'],   // 30/11 23:59 en Guayaquil
        ['2026-12-01 05:00:00', 'acceso.usuario.creado', 'Alta de usuario', $this->ana, 'Usuario'],     // 01/12 00:00
        ['2026-12-02 04:59:59', 'acceso.sesion.fallida', 'Inicio de sesión fallido', null, 'Usuario'], // 01/12 23:59:59
        ['2026-12-02 05:00:00', 'portafolio.proyecto.creado', 'Alta de proyecto', $this->ana, 'Proyecto'], // 02/12 00:00, otra spec
    ];

    foreach ($entradas as [$fecha, $accion, $descripcion, $actor, $tipo]) {
        RegistroAuditoria::factory()->create([
            'ocurrido_en' => CarbonImmutable::parse($fecha, 'UTC'),
            'accion' => $accion,
            'descripcion_accion' => $descripcion,
            'actor_id' => $actor ? (string) $actor->getKey() : null,
            'actor_nombre' => $actor ? $actor->name : 'Visitante',
            'elemento_tipo' => $tipo,
        ]);
    }
});

function accionesDe(ConsultaAuditoria $consulta, FiltrosAuditoria $filtros): array
{
    return $consulta->buscar($filtros)->getCollection()->pluck('accion')->all();
}

it('ordena de la más reciente a la más antigua y pagina de 25 en 25', function () {
    RegistroAuditoria::factory()->count(30)->create(['ocurrido_en' => CarbonImmutable::parse('2026-11-01', 'UTC')]);

    $pagina = $this->consulta->buscar(new FiltrosAuditoria);

    expect($pagina->perPage())->toBe(25)
        ->and($pagina->total())->toBe(34)
        ->and($pagina->getCollection()->take(4)->pluck('accion')->all())->toBe([
            'portafolio.proyecto.creado', 'acceso.sesion.fallida', 'acceso.usuario.creado', 'acceso.sesion.iniciada',
        ]);
});

it('filtra por persona, incluidos los visitantes', function () {
    expect(accionesDe($this->consulta, new FiltrosAuditoria(persona: (string) $this->ana->getKey())))
        ->toBe(['portafolio.proyecto.creado', 'acceso.usuario.creado', 'acceso.sesion.iniciada'])
        ->and(accionesDe($this->consulta, new FiltrosAuditoria(persona: FiltrosAuditoria::VISITANTE)))
        ->toBe(['acceso.sesion.fallida']);
});

it('filtra por acción y por tipo de elemento', function () {
    expect(accionesDe($this->consulta, new FiltrosAuditoria(accion: 'acceso.usuario.creado')))->toBe(['acceso.usuario.creado'])
        ->and(accionesDe($this->consulta, new FiltrosAuditoria(tipo: 'Proyecto')))->toBe(['portafolio.proyecto.creado']);
});

it('filtra por fechas en la hora de Guayaquil, con los extremos incluidos', function () {
    $dia = CarbonImmutable::parse('2026-12-01', 'America/Guayaquil');

    expect(accionesDe($this->consulta, new FiltrosAuditoria(desde: $dia, hasta: $dia)))
        ->toBe(['acceso.sesion.fallida', 'acceso.usuario.creado'])
        ->and(accionesDe($this->consulta, new FiltrosAuditoria(desde: $dia->addDay())))->toBe(['portafolio.proyecto.creado'])
        ->and(accionesDe($this->consulta, new FiltrosAuditoria(hasta: $dia->subDay())))->toBe(['acceso.sesion.iniciada']);
});

it('combina los filtros', function () {
    $dia = CarbonImmutable::parse('2026-12-01', 'America/Guayaquil');

    expect(accionesDe($this->consulta, new FiltrosAuditoria(persona: (string) $this->ana->getKey(), tipo: 'Usuario', desde: $dia)))
        ->toBe(['acceso.usuario.creado']);
});

it('ofrece como opciones las personas, acciones y tipos que hay en la bitácora, también de otras specs', function () {
    $opciones = $this->consulta->opcionesDeFiltro();

    expect($opciones->personas)->toBe([(string) $this->ana->getKey() => 'Ana Torres'])
        ->and($opciones->acciones)->toBe([
            'acceso.sesion.fallida' => 'Inicio de sesión fallido',
            'acceso.sesion.iniciada' => 'Inicio de sesión',
            'acceso.usuario.creado' => 'Alta de usuario',
            'portafolio.proyecto.creado' => 'Alta de proyecto',
        ])
        ->and($opciones->tipos)->toBe(['Proyecto', 'Usuario']);
});
