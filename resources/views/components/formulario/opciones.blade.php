{{--
    Grupo de opciones exclusivas (2-5) como radios en un fieldset con leyenda (docs/sistema-de-diseno.md → "Opciones";
    spec 002, research D-23). Para 6 opciones o más, x-formulario.seleccion.
    $opciones: valor => [etiqueta, descripción].
    El id del grupo (campo-{name}, o id si se indica) apunta al primer radio, para que el resumen de errores pueda enlazarlo.
--}}
@props([
    'name',
    'legend',
    'opciones' => [],
    'value' => null,
    'requerido' => false,
    'id' => null,
])

@php
    $error = $errors->first($name);
    $seleccionado = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
    $idGrupo = $id ?? 'campo-'.$name;
@endphp

<fieldset @if ($error) aria-describedby="{{ $idGrupo }}-error" @endif>
    <legend class="font-medium text-texto">
        {{ $legend }}
        @if ($requerido)
            <span class="text-error" aria-hidden="true">*</span>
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
                    class="mt-0.5 size-5 shrink-0 accent-primario focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco"
                >
                <div>
                    <label for="{{ $idOpcion }}" class="font-medium text-texto">{{ $etiqueta }}</label>
                    <p id="{{ $idOpcion }}-descripcion" class="text-pequeno text-texto-secundario">{{ $descripcion }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <x-formulario.error :id="$idGrupo.'-error'" :mensaje="$error" class="mt-2" />
</fieldset>
