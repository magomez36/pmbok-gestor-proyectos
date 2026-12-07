<?php

namespace App\Models\Enums;

/** Estrategia de respuesta a un riesgo (amenazas y oportunidades; data-model.md → riesgos.estrategia). */
enum EstrategiaRiesgo: string
{
    case Evitar = 'evitar';
    case Mitigar = 'mitigar';
    case Transferir = 'transferir';
    case Aceptar = 'aceptar';
    case Escalar = 'escalar';
    case Explotar = 'explotar';
    case Mejorar = 'mejorar';
    case Compartir = 'compartir';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Evitar => 'Evitar',
            self::Mitigar => 'Mitigar',
            self::Transferir => 'Transferir',
            self::Aceptar => 'Aceptar',
            self::Escalar => 'Escalar',
            self::Explotar => 'Explotar',
            self::Mejorar => 'Mejorar',
            self::Compartir => 'Compartir',
        };
    }
}
