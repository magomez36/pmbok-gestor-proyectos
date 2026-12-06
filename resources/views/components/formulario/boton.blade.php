{{--
    Botón con área de pulsación suficiente (≥ 44 px, WCAG 2.5.8) y foco visible (spec 002, research D-23).
    Variantes: primario (por defecto), secundario, peligro. Tipo submit por defecto.
--}}
@props(['variante' => 'primario', 'type' => 'submit'])

@php
    $estilos = match ($variante) {
        'secundario' => 'border border-slate-500 bg-white text-slate-900 hover:bg-slate-100',
        'peligro' => 'bg-red-800 text-white hover:bg-red-900',
        default => 'bg-blue-700 text-white hover:bg-blue-800',
    };
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center justify-center rounded-md px-4 py-2 font-semibold focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700 '.$estilos]) }}>
    {{ $slot }}
</button>
