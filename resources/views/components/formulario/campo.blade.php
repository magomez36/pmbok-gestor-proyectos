{{--
    Campo de texto accesible (docs/sistema-de-diseno.md → "Campo"; WCAG 2.2 AA y Modern Web Guidance "forms").
    Etiqueta visible separada y asociada, ayuda persistente, error en línea enlazado con aria-describedby,
    aria-invalid solo cuando hay error y foco visible. Nunca devuelve el valor de una contraseña.
    Los atributos extra (autocomplete, maxlength, min, inputmode…) van al <input>.
    Uso: <x-formulario.campo name="email" type="email" label="Correo" autocomplete="username" requerido />
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'ayuda' => null,
    'requerido' => false,
    'id' => null,
])

@php
    $id ??= 'campo-'.$name;
    $error = $errors->first($name);
    $esIdentificador = in_array($type, ['email', 'password', 'search', 'url'], true);
    $describedBy = collect([$ayuda ? $id.'-ayuda' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
    $valor = $type === 'password' ? null : old($name, $value);
@endphp

<div class="flex flex-col gap-1">
    <x-formulario.etiqueta :para="$id" :requerido="$requerido">{{ $label }}</x-formulario.etiqueta>

    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-pequeno text-texto-secundario">{{ $ayuda }}</p>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($valor !== null) value="{{ $valor }}" @endif
        @if ($requerido) required @endif
        @if ($esIdentificador) spellcheck="false" autocapitalize="none" @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'min-h-11 w-full rounded-control bg-superficie px-3 py-2 text-texto focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco focus-visible:shadow-halo transicion-suave '.($error ? 'border-2 border-error' : 'border border-borde-control')]) }}
    >

    <x-formulario.error :id="$id.'-error'" :mensaje="$error" />
</div>
