{{-- Valor de un cambio o dato de la bitácora en texto legible (spec 002, FR-028). --}}
@if ($valor === null || $valor === '')
    <span class="text-texto-secundario">(vacío)</span>
@elseif (is_bool($valor))
    {{ $valor ? 'Sí' : 'No' }}
@elseif (is_array($valor))
    <code class="break-all font-mono text-pequeno">{{ json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code>
@else
    {{ $valor }}
@endif
