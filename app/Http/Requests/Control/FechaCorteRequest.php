<?php

namespace App\Http\Requests\Control;

use App\Support\Fechas;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

/** Fecha de corte del valor ganado, hoy si no se indica (spec 008, FR-001, FR-003). Consultar y guardar usan la misma regla. */
class FechaCorteRequest extends GestionControlRequest
{
    public function authorize(): bool
    {
        Gate::authorize($this->isMethod('GET') ? 'proyecto.ver' : 'proyecto.gestionar', $this->proyecto());

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['corte' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.Fechas::ahora()->toDateString()]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['corte.date_format' => 'Elige una fecha de corte válida.', 'corte.before_or_equal' => 'La fecha de corte no puede ser futura.'];
    }

    /** Día del calendario a medianoche UTC, como lo guarda el contrato de la 003. */
    public function corte(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->texto('corte') ?? Fechas::ahora()->toDateString(), 'UTC');
    }

    /** Sin el corte rechazado: si no, la consulta se redirigiría a sí misma. */
    protected function getRedirectUrl(): string
    {
        return route('control.valor-ganado.show', $this->proyecto());
    }
}
