<?php

use App\Models\RegistroAuditoria;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

it('no permite modificar una entrada existente', function () {
    $registro = RegistroAuditoria::factory()->create(['descripcion_accion' => 'Original']);

    expect(fn () => $registro->update(['descripcion_accion' => 'Cambiada']))->toThrow(LogicException::class);
    expect($registro->fresh()->descripcion_accion)->toBe('Original');
});

it('no permite borrar una entrada', function () {
    $registro = RegistroAuditoria::factory()->create();

    expect(fn () => $registro->delete())->toThrow(LogicException::class);
    expect(RegistroAuditoria::query()->count())->toBe(1);
});
