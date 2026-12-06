<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

it('invalida una sesión abierta cuando cambia la contraseña', function () {
    Route::middleware(['web', 'interno'])->get('/_prueba/interna', fn () => 'dentro');
    $usuario = User::factory()->create(['password' => 'Antigua-123']);

    $this->actingAs($usuario)->get('/_prueba/interna')->assertOk();

    $usuario->update(['password' => 'Nueva-12345']);

    $this->get('/_prueba/interna')->assertRedirect(route('login'));
    $this->assertGuest();
});
