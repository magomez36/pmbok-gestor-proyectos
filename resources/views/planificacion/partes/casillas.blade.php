{{--
    Grupo de casillas con leyenda, ayuda y error en línea (spec 006, research D-16). El sistema de diseño no tiene este
    componente: sigue el marcado de portafolio/entregables/_dominios (research D-29 de la 003) y se sustituirá cuando exista.
    $name, $leyenda, $ayuda, $opciones (valor => etiqueta) y $elegidas (list<string>).
--}}
@php
    $error = $errors->first($name) ?: $errors->first($name.'.*');
    $marcadas = array_map('strval', (array) old($name, $errors->any() ? [] : $elegidas));
@endphp

<fieldset @if ($error) aria-describedby="campo-{{ $name }}-error" @endif>
    <legend class="font-medium text-texto">
        {{ $leyenda }}
        <span class="text-error" aria-hidden="true">*</span>
        <span class="sr-only">(obligatorio, al menos una opción)</span>
    </legend>
    <p id="campo-{{ $name }}-ayuda" class="text-pequeno text-texto-secundario">{{ $ayuda }}</p>

    <div class="mt-2 grid gap-3">
        @foreach ($opciones as $valor => $etiqueta)
            @php($idCasilla = 'campo-'.$name.($loop->first ? '' : '-'.$valor))
            <div class="flex items-start gap-3">
                <input type="checkbox" id="{{ $idCasilla }}" name="{{ $name }}[]" value="{{ $valor }}"
                    @checked(in_array((string) $valor, $marcadas, true))
                    @if ($error) aria-invalid="true" @endif
                    @if ($loop->first) aria-describedby="campo-{{ $name }}-ayuda" @endif
                    class="mt-0.5 size-5 shrink-0 accent-primario focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">
                <label for="{{ $idCasilla }}" class="text-texto">{{ $etiqueta }}</label>
            </div>
        @endforeach
    </div>

    <x-formulario.error :id="'campo-'.$name.'-error'" :mensaje="$error" class="mt-2" />
</fieldset>
