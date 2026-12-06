{{--
    Campo de formulario accesible (spec 002, research D-23; WCAG 2.2 AA y Modern Web Guidance "forms").
    Etiqueta visible asociada, ayuda persistente, error en línea enlazado con aria-describedby,
    aria-invalid solo cuando hay error y foco visible. Nunca devuelve el valor de una contraseña.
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
    $esIdentificador = in_array($type, ['email', 'password'], true);
    $describedBy = collect([$ayuda ? $id.'-ayuda' : null, $error ? $id.'-error' : null])->filter()->implode(' ');
    $valor = $type === 'password' ? null : old($name, $value);
@endphp

<div class="mb-5 flex flex-col gap-1">
    <label for="{{ $id }}" class="font-medium text-slate-900">
        {{ $label }}
        @if ($requerido)
            <span class="text-red-800" aria-hidden="true">*</span>
            <span class="sr-only">(obligatorio)</span>
        @endif
    </label>

    @if ($ayuda)
        <p id="{{ $id }}-ayuda" class="text-sm text-slate-700">{{ $ayuda }}</p>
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
        {{ $attributes->merge(['class' => 'min-h-11 w-full max-w-md rounded-md border px-3 py-2 text-base text-slate-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700 '.($error ? 'border-red-800 border-2' : 'border-slate-500')]) }}
    >

    @if ($error)
        <p id="{{ $id }}-error" class="flex items-start gap-1 text-sm font-medium text-red-800">
            <span aria-hidden="true">▲</span>
            <span><span class="sr-only">Error: </span>{{ $error }}</span>
        </p>
    @endif
</div>
