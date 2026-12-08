<?php

namespace App\Services\Inicio;

use App\Models\Enums\Fase;
use App\Models\Proyecto;

/**
 * Reglas del ciclo de vida de la fase de Inicio (spec 004, FR-002 y FR-008; research D-04, D-07).
 *
 * No son reglas de acceso (de eso se encargan los Gates `proyecto.*` de la 002), sino del estado del
 * proyecto: devuelven el motivo por el que no se puede cambiar algo, o null. Las usan los servicios (que
 * lanzan el error), los controladores (que redirigen con el motivo) y las vistas (que ocultan las acciones).
 */
final class ReglasInicio
{
    public const MENSAJE_CERRADO = 'El proyecto está cerrado: el acta y los interesados solo se pueden consultar.';

    public function impedimentoParaActa(Proyecto $proyecto): ?string
    {
        return match (true) {
            $proyecto->estaCerrado() => self::MENSAJE_CERRADO,
            $proyecto->fase !== Fase::Inicio => "El proyecto está en la fase de {$proyecto->fase->etiqueta()}: el acta de constitución solo se puede cambiar en la fase de Inicio.",
            default => null,
        };
    }

    public function impedimentoParaInteresados(Proyecto $proyecto): ?string
    {
        return $proyecto->estaCerrado() ? self::MENSAJE_CERRADO : null;
    }

    public function actaEditable(Proyecto $proyecto): bool
    {
        return $this->impedimentoParaActa($proyecto) === null;
    }

    public function interesadosEditables(Proyecto $proyecto): bool
    {
        return $this->impedimentoParaInteresados($proyecto) === null;
    }
}
