<?php

namespace App\Services\Observabilidad;

/**
 * Una métrica del PR con su umbral (data-model.md §2). Sin umbral es informativa; sin valor, no
 * disponible; con umbral, está dentro si `valor <= umbral`.
 */
final readonly class MetricaPr
{
    public function __construct(
        public ?float $valor,
        public ?float $umbral,
        public ResultadoMetrica $resultado,
    ) {}

    public static function evaluar(?float $valor, ?float $umbral): self
    {
        $valor = $valor === null ? null : round($valor, 1);

        $resultado = match (true) {
            $valor === null => ResultadoMetrica::NoDisponible,
            $umbral === null => ResultadoMetrica::Informativa,
            $valor <= $umbral => ResultadoMetrica::Dentro,
            default => ResultadoMetrica::Fuera,
        };

        return new self($valor, $umbral, $resultado);
    }

    /** @return array{valor: float|null, umbral: int|float|null, comparacion: string|null, resultado: string} */
    public function toArray(): array
    {
        return [
            'valor' => $this->valor,
            'umbral' => $this->umbralParaJson(),
            'comparacion' => $this->umbral === null ? null : '<=',
            'resultado' => $this->resultado->value,
        ];
    }

    /** El umbral como entero si no tiene decimales (1 000, no 1000.0); null si la métrica es informativa. */
    private function umbralParaJson(): int|float|null
    {
        if ($this->umbral === null) {
            return null;
        }

        return fmod($this->umbral, 1.0) === 0.0 ? (int) $this->umbral : $this->umbral;
    }
}
