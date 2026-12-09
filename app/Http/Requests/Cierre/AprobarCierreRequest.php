<?php

namespace App\Http\Requests\Cierre;

use App\Http\Requests\Planificacion\SolicitudPlanificacion;
use App\Http\Requests\Portafolio\AvanzarFaseRequest;
use App\Services\Portafolio\Fases\AprobacionFase;
use Illuminate\Support\Arr;

/**
 * Aprobación del cierre por el sponsor (spec 009, FR-011; contracts/rutas-http.md → Formularios). Las reglas son las
 * del paso de fase de la 003, sin `fase`, que es siempre Cierre (research D-09).
 */
class AprobarCierreRequest extends SolicitudPlanificacion
{
    /** @return array<string, list<mixed>> */
    public static function reglas(): array
    {
        return Arr::except(AvanzarFaseRequest::reglas(), ['fase']);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return self::reglas();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return AvanzarFaseRequest::mensajes();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return AvanzarFaseRequest::atributos();
    }

    public function aprobacion(): AprobacionFase
    {
        return AvanzarFaseRequest::aprobacionDe($this->safe()->all());
    }
}
