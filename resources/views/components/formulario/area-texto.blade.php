{{--
    Texto largo (docs/sistema-de-diseno.md → "Área de texto"): descripciones, justificaciones, actas.
    Mismo contrato que x-formulario.campo (etiqueta, ayuda, error en línea). Se puede redimensionar en vertical.
    Uso: <x-formulario.area-texto name="justificacion" label="Justificación" maxlength="2000" requerido />
--}}
@props([
    'name',
    'label',
    'value' => null,
    'ayuda' => null,
    'requerido' => false,
    'id' => null,
    'filas' => 5,
])

@php
    $id ??= 'campo-'.$name;
    $error = $errors->first($name);
    $describedBy = collect([$ayuda ? $id.'-ayuda' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
@endphp

<div class="flex flex-col gap-1">
    <x-formulario.etiqueta :para="$id" :requerido="$requerido">{{ $label }}</x-formulario.etiqueta>

    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-pequeno text-texto-secundario">{{ $ayuda }}</p>
    @endif

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $filas }}"
        @if ($requerido) required @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'w-full resize-y rounded-control bg-superficie px-3 py-2 text-texto focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco focus-visible:shadow-halo transicion-suave '.($error ? 'border-2 border-error' : 'border border-borde-control')]) }}
    >{{ old($name, $value) }}</textarea>

    <x-formulario.error :id="$id.'-error'" :mensaje="$error" />
</div>
