<?php

namespace App\Services\Demo;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Un paso de la guía de uso (spec 012, data-model.md → "Guía de uso"). Si nombra una ruta sin parámetros,
 * la pantalla enlaza a ella cuando el usuario puede abrirla; si no, el texto dice dónde está.
 */
final readonly class PasoGuia
{
    public function __construct(
        public string $texto,
        public ?string $ruta = null,
        public ?string $enlace = null,
        public bool $soloSuperadmin = false,
    ) {}

    /** URL del enlace para este usuario, o null si el paso no enlaza o el usuario no puede abrirlo. */
    public function urlPara(User $usuario): ?string
    {
        if ($this->ruta === null || ! Route::has($this->ruta) || ($this->soloSuperadmin && ! $usuario->esSuperadmin())) {
            return null;
        }

        return route($this->ruta);
    }
}
