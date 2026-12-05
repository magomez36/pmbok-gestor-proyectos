<?php

use App\Models\Rol;
use App\Models\User;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Carbon\CarbonImmutable;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

it('devuelve solo los campos que cambian', function () {
    $cambios = Cambios::entre(
        ['name' => 'Ana', 'email' => 'ana@x.com', 'rol' => 'administrador'],
        ['name' => 'Ana', 'email' => 'ana.t@x.com', 'rol' => 'superadmin'],
    );

    expect($cambios)->toHaveCount(2)
        ->and($cambios[0])->toEqual(new Cambio('email', 'ana@x.com', 'ana.t@x.com'))
        ->and($cambios[1])->toEqual(new Cambio('rol', 'administrador', 'superadmin'));
});

it('limita la comparación a los campos indicados', function () {
    $cambios = Cambios::entre(['a' => 1, 'b' => 1], ['a' => 2, 'b' => 2], ['b']);

    expect($cambios)->toEqual([new Cambio('b', 1, 2)]);
});

it('trata un campo ausente como null (alta)', function () {
    expect(Cambios::entre([], ['name' => 'Ana']))->toEqual([new Cambio('name', null, 'Ana')]);
});

it('devuelve una lista vacía si no hay diferencias', function () {
    expect(Cambios::entre(['a' => 1], ['a' => 1]))->toBe([]);
});

it('normaliza enums, fechas, identificadores y arrays', function () {
    $fecha = CarbonImmutable::parse('2026-12-05 10:00:00', 'America/Guayaquil');
    $id = new ObjectId;

    $cambios = Cambios::entre(
        ['rol' => Rol::Administrador, 'fecha' => null, 'id' => null, 'lista' => null, 'bson' => null],
        ['rol' => Rol::Superadmin, 'fecha' => $fecha, 'id' => $id, 'lista' => ['x' => Rol::Superadmin], 'bson' => new UTCDateTime($fecha)],
    );

    expect($cambios[0]->anterior)->toBe('administrador')
        ->and($cambios[0]->nuevo)->toBe('superadmin')
        ->and($cambios[1]->nuevo)->toBe('2026-12-05T15:00:00Z')
        ->and($cambios[2]->nuevo)->toBe((string) $id)
        ->and($cambios[3]->nuevo)->toBe(['x' => 'superadmin'])
        ->and($cambios[4]->nuevo)->toBe('2026-12-05T15:00:00Z');
});

it('convierte un cambio en array para guardarlo', function () {
    expect((new Cambio('rol', 'a', 'b'))->aArray())->toBe(['campo' => 'rol', 'anterior' => 'a', 'nuevo' => 'b']);
});

it('describe a un usuario como elemento auditado', function () {
    $usuario = new User(['name' => 'Ana Torres', 'email' => 'ana@pmbok.local']);
    $usuario->setAttribute('_id', 'abc123');

    $elemento = ElementoAuditado::deUsuario($usuario);

    expect($elemento->tipo)->toBe('Usuario')
        ->and($elemento->id)->toBe('abc123')
        ->and($elemento->descripcion)->toBe('Ana Torres <ana@pmbok.local>');
});
