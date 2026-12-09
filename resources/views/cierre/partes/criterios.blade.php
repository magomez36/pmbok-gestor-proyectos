{{--
    Casillas de los criterios de calidad cumplidos del informe (spec 009, FR-007). Opcionales: puede no cumplirse
    ninguno. Sigue el marcado de planificacion/partes/casillas (spec 006, research D-16), que las exige.
    $criterios: los del plan (descripción, métrica y objetivo); $cumplidos: índices marcados.
--}}
@php
    $name = 'criterios_cumplidos';
    $error = $errors->first($name) ?: $errors->first($name.'.*');
    $marcadas = array_map('strval', (array) old($name, $errors->any() ? [] : $cumplidos));
@endphp

<fieldset @if ($error) aria-describedby="campo-{{ $name }}-error" @endif>
    <legend class="font-medium text-texto">Criterios de calidad cumplidos</legend>
    <p id="campo-{{ $name }}-ayuda" class="text-pequeno text-texto-secundario">Marca los criterios de calidad del plan que el resultado cumple.</p>

    <div class="mt-2 grid gap-3">
        @foreach (array_values($criterios) as $indice => $criterio)
            @php($idCasilla = 'campo-'.$name.($loop->first ? '' : '-'.$indice))
            <div class="flex items-start gap-3">
                <input type="checkbox" id="{{ $idCasilla }}" name="{{ $name }}[]" value="{{ $indice }}"
                    @checked(in_array((string) $indice, $marcadas, true))
                    @if ($error) aria-invalid="true" @endif
                    @if ($loop->first) aria-describedby="campo-{{ $name }}-ayuda" @endif
                    class="mt-0.5 size-5 shrink-0 accent-primario focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">
                <label for="{{ $idCasilla }}" class="text-texto">{{ $criterio['descripcion'] }} <span class="text-texto-secundario">(objetivo: {{ $criterio['objetivo'] }})</span></label>
            </div>
        @endforeach
    </div>

    <x-formulario.error :id="'campo-'.$name.'-error'" :mensaje="$error" class="mt-2" />
</fieldset>
