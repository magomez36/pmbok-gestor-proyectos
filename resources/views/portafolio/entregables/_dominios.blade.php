{{--
    Casillas de los dominios de desempeño del PMBOK 7 (al menos uno; FR-012). El sistema de diseño no tiene
    todavía un grupo de casillas: este parcial reproduce el marcado y las clases de x-formulario.opciones
    (fieldset con leyenda, error en línea, id campo-dominios en la primera casilla para el resumen de errores)
    y se sustituirá por el componente cuando exista (research D-29).
--}}
@php
    $error = $errors->first('dominios') ?: $errors->first('dominios.*');
    $elegidos = array_map('strval', (array) old('dominios', $seleccionados));
@endphp

<fieldset @if ($error) aria-describedby="campo-dominios-error" @endif>
    <legend class="font-medium text-texto">
        Dominios de desempeño
        <span class="text-error" aria-hidden="true">*</span>
        <span class="sr-only">(obligatorio, al menos uno)</span>
    </legend>
    <p id="campo-dominios-ayuda" class="text-pequeno text-texto-secundario">Los dominios del PMBOK 7 a los que contribuye. Elige al menos uno.</p>

    <div class="mt-2 grid gap-3 sm:grid-cols-2">
        @foreach ($dominios as $valor => $etiqueta)
            @php($idCasilla = $loop->first ? 'campo-dominios' : 'campo-dominios-'.$valor)
            <div class="flex items-start gap-3">
                <input type="checkbox" id="{{ $idCasilla }}" name="dominios[]" value="{{ $valor }}"
                    @checked(in_array((string) $valor, $elegidos, true))
                    @if ($error) aria-invalid="true" @endif
                    @if ($loop->first) aria-describedby="campo-dominios-ayuda" @endif
                    class="mt-0.5 size-5 shrink-0 accent-primario focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">
                <label for="{{ $idCasilla }}" class="font-medium text-texto">{{ $etiqueta }}</label>
            </div>
        @endforeach
    </div>

    <x-formulario.error id="campo-dominios-error" :mensaje="$error" class="mt-2" />
</fieldset>
