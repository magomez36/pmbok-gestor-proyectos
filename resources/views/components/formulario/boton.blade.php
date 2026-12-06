{{--
    Botón del sistema de diseño (docs/sistema-de-diseno.md → "Botón"). Área de pulsación ≥ 44 px (WCAG 2.5.8) y foco visible.
    Variantes: primario (por defecto, una por pantalla), secundario y peligro (acciones destructivas).
    Primario y peligro llevan un degradado vertical entre su color y su tono de hover; el texto cumple AA en todo el
    recorrido, en claro y en oscuro (lo comprueba ModoOscuroTest).
    Con href se pinta como enlace (<a>) con el mismo aspecto: úsalo para navegar, no para enviar datos.
    Estados: hover, foco (anillo + halo), pulsado (escala 0,97), deshabilitado (disabled) y cargando (aria-busy).
    cargando: pinta el botón ya ocupado (aria-busy="true", aro que gira). Además, al enviar un formulario POST,
    resources/js/botones.js marca así el botón que lo envió y evita el doble envío; no hace falta hacer nada en la vista.
    Uso: <x-formulario.boton>Guardar</x-formulario.boton>
         <x-formulario.boton variante="secundario" :href="route('usuarios.index')">Cancelar</x-formulario.boton>
         <x-formulario.boton cargando>Guardando…</x-formulario.boton>
--}}
@props(['variante' => 'primario', 'type' => 'submit', 'href' => null, 'cargando' => false])

@php
    $estilos = match ($variante) {
        'secundario' => 'border border-borde-control bg-superficie text-texto hover:bg-superficie-alterna',
        'peligro' => 'border border-error-hover bg-error bg-linear-to-b/srgb from-error to-error-hover text-texto-invertido hover:bg-error-hover hover:bg-none',
        default => 'border border-primario-hover bg-primario bg-linear-to-b/srgb from-primario to-primario-hover text-texto-invertido hover:bg-primario-hover hover:bg-none',
    };
    $clases = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-control px-4 py-2 text-center font-semibold no-underline '
        .'transicion-suave focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco focus-visible:shadow-halo '
        .'motion-safe:active:scale-[.97] motion-safe:active:duration-(--duracion-pulsado) aria-busy:cursor-progress '
        .'disabled:cursor-not-allowed disabled:border-borde disabled:bg-superficie-alterna disabled:bg-none disabled:text-texto-secundario disabled:scale-100 '
        .$estilos;
@endphp

@if ($href)
    <a href="{{ $href }}" data-boton{!! $cargando ? ' aria-busy="true"' : '' !!} {{ $attributes->merge(['class' => $clases]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" data-boton{!! $cargando ? ' aria-busy="true"' : '' !!} {{ $attributes->merge(['class' => $clases]) }}>{{ $slot }}</button>
@endif
