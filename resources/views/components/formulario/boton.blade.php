{{--
    Botón del sistema de diseño (docs/sistema-de-diseno.md → "Botón"). Área de pulsación ≥ 44 px (WCAG 2.5.8) y foco visible.
    Variantes: primario (por defecto, una por pantalla), secundario y peligro (acciones destructivas).
    Con href se pinta como enlace (<a>) con el mismo aspecto: úsalo para navegar, no para enviar datos.
    Uso: <x-formulario.boton>Guardar</x-formulario.boton>
         <x-formulario.boton variante="secundario" :href="route('usuarios.index')">Cancelar</x-formulario.boton>
--}}
@props(['variante' => 'primario', 'type' => 'submit', 'href' => null])

@php
    $estilos = match ($variante) {
        'secundario' => 'border border-borde-control bg-superficie text-texto hover:bg-superficie-alterna',
        'peligro' => 'border border-error bg-error text-texto-invertido hover:bg-error-hover',
        default => 'border border-primario bg-primario text-texto-invertido hover:bg-primario-hover',
    };
    $clases = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-control px-4 py-2 text-center font-semibold no-underline focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco '.$estilos;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $clases]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $clases]) }}>{{ $slot }}</button>
@endif
