{{--
    Lista desplegable accesible (docs/sistema-de-diseno.md → "Selección"). Para 6 opciones o más, o para filtros;
    con 2-5 opciones exclusivas en un formulario usa x-formulario.opciones (radios visibles).
    $opciones: valor => etiqueta. $vacia: texto de la primera opción sin valor ("Todos", "Elige una opción"…).
    Uso: <x-formulario.seleccion name="rol" label="Rol" :opciones="$roles" vacia="Todos" :value="$filtros['rol'] ?? null" />
--}}
@props([
    'name',
    'label',
    'opciones' => [],
    'value' => null,
    'vacia' => null,
    'ayuda' => null,
    'requerido' => false,
    'id' => null,
])

@php
    $id ??= 'campo-'.$name;
    $error = $errors->first($name);
    $describedBy = collect([$ayuda ? $id.'-ayuda' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
    $seleccionado = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value);
@endphp

<div class="flex flex-col gap-1">
    <x-formulario.etiqueta :para="$id" :requerido="$requerido">{{ $label }}</x-formulario.etiqueta>

    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-pequeno text-texto-secundario">{{ $ayuda }}</p>
    @endif

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($requerido) required @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'min-h-11 w-full rounded-control bg-superficie px-3 py-2 text-texto focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco focus-visible:shadow-halo transicion-suave '.($error ? 'border-2 border-error' : 'border border-borde-control')]) }}
    >
        @if ($vacia !== null)
            <option value="">{{ $vacia }}</option>
        @endif
        @foreach ($opciones as $valor => $etiqueta)
            <option value="{{ $valor }}" @selected($seleccionado === (string) $valor)>{{ $etiqueta }}</option>
        @endforeach
    </select>

    <x-formulario.error :id="$id.'-error'" :mensaje="$error" />
</div>
