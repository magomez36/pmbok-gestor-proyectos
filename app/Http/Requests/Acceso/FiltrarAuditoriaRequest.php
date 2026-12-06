<?php

namespace App\Http\Requests\Acceso;

use App\Models\RegistroAuditoria;
use App\Services\Acceso\Auditoria\FiltrosAuditoria;
use Illuminate\Foundation\Http\FormRequest;

/** Filtros de la bitácora (spec 002, FR-028; contracts/rutas-http.md → "Bitácora"). */
class FiltrarAuditoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', RegistroAuditoria::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'persona' => ['nullable', 'string', 'max:64'],
            'accion' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'string', 'max:100'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ];
    }

    public function filtros(): FiltrosAuditoria
    {
        /** @var array{persona?: string|null, accion?: string|null, tipo?: string|null, desde?: string|null, hasta?: string|null} $valores */
        $valores = $this->safe()->only(['persona', 'accion', 'tipo', 'desde', 'hasta']);

        return FiltrosAuditoria::desdeFormulario($valores);
    }
}
