<?php

namespace App\Services\Portafolio;

use App\Models\Proyecto;
use Illuminate\Contracts\View\Factory as Vistas;
use Illuminate\Support\HtmlString;

/**
 * Punto de extensión del detalle del proyecto (spec 003; R-1 y D-15 de la spec 004; docs/contratos.md §8):
 * cada área que tenga pantallas de un proyecto (fases, seguimiento, CMI) aporta sus accesos con el parcial
 * "{area}.partes.enlaces-proyecto", sin tocar la vista de detalle. El parcial recibe $proyecto, pinta cero o más
 * x-ui.acceso-rapido y decide con @can quién ve cada uno. Los parciales que no existen o no pintan nada se omiten.
 */
class EnlacesDelProyecto
{
    /** Áreas que pueden aportar accesos, en el orden en que se muestran: el ciclo de vida y después el CMI. */
    public const AREAS = ['inicio', 'planificacion', 'ejecucion', 'control', 'cierre', 'cmi'];

    /** Nombre del parcial dentro de la carpeta de vistas de cada área. */
    public const PARCIAL = 'partes.enlaces-proyecto';

    /**
     * @param  list<string>  $areas  carpetas de vistas que se consultan, en orden (los tests usan otras)
     */
    public function __construct(
        private readonly Vistas $vistas,
        private readonly array $areas = self::AREAS,
    ) {}

    /**
     * Accesos de cada área para este proyecto, ya pintados y en el orden de las áreas.
     *
     * @return list<HtmlString>
     */
    public function para(Proyecto $proyecto): array
    {
        $bloques = [];

        foreach ($this->areas as $area) {
            $vista = $area.'.'.self::PARCIAL;

            if (! $this->vistas->exists($vista)) {
                continue;
            }

            $html = trim($this->vistas->make($vista, ['proyecto' => $proyecto])->render());

            if ($html !== '') {
                $bloques[] = new HtmlString($html);
            }
        }

        return $bloques;
    }
}
