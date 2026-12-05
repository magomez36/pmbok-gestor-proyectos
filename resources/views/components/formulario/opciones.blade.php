{{--
    Grupo de opciones exclusivas (2-5) como radios en un fieldset con leyenda (spec 002, research D-23).
    $opciones: valor => [etiqueta, descripción].
    El id del grupo (campo-{name}) apunta al primer radio, para que el resumen de errores pueda enlazarlo.
--}}
@props([
    'name',
    'legend',
    'opciones' => [],
    'value' => null,
    'requerido' => false,
])

@php
    $error = $errors->first($name);
    $seleccionado = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $idGrupo = 'campo-'.$name;
@endphp

<fieldset class="mb-5" @if ($error) aria-describedby="{{ $idGrupo }}-error" @endif>
    <legend class="font-medium text-slate-900">
        {{ $legend }}
        @if ($requerido)
            <span class="text-red-800" aria-hidden="true">*</span>
            <span class="sr-only">(obligatorio)</span>
        @endif
    </legend>

    <div class="mt-2 flex flex-col gap-3">
        @foreach ($opciones as $valor => [$etiqueta, $descripcion])
            @php($idOpcion = $loop->first ? $idGrupo : $idGrupo.'-'.$valor)
            <div class="flex items-start gap-3">
                <input
                    type="radio"
                    id="{{ $idOpcion }}"
                    name="{{ $name }}"
                    value="{{ $valor }}"
                    @checked($seleccionado === (string) $valor)
                    @if ($requerido) required @endif
                    @if ($error) aria-invalid="true" @endif
                    aria-describedby="{{ $idOpcion }}-descripcion"
                    class="mt-1 size-5 accent-blue-700 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700"
                >
                <div>
                    <label for="{{ $idOpcion }}" class="font-medium text-slate-900">{{ $etiqueta }}</label>
                    <p id="{{ $idOpcion }}-descripcion" class="text-sm text-slate-700">{{ $descripcion }}</p>
                </div>
            </div>
        @endforeach
    </div>

    @if ($error)
        <p id="{{ $idGrupo }}-error" class="mt-2 flex items-start gap-1 text-sm font-medium text-red-800">
            <span aria-hidden="true">▲</span>
            <span><span class="sr-only">Error: </span>{{ $error }}</span>
        </p>
    @endif
</fieldset>
