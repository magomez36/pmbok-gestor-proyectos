{{--
    Icono decorativo (docs/sistema-de-diseno.md → "Icono"): trazo de 24 × 24 en el color del texto (currentColor),
    oculto a los lectores de pantalla. Nunca es el único portador de significado: siempre acompaña a un texto.
    nombre: usuarios | bitacora | estado | portafolio | cuadro-de-mando | proyectos | sol | luna (otro lanza una excepción;
    un icono nuevo se añade aquí en un PR del sistema de diseño).
    Uso: <x-ui.icono nombre="usuarios" class="size-5" />
--}}
@props(['nombre'])

@php
    $trazos = match ($nombre) {
        'usuarios' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'bitacora' => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/>',
        'estado' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'portafolio' => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/>',
        'cuadro-de-mando' => '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>',
        'proyectos' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
        'sol' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>',
        'luna' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9z"/>',
        default => throw new \InvalidArgumentException("Icono desconocido: {$nombre}."),
    };
@endphp

<svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
    {{ $attributes->merge(['class' => 'size-6 shrink-0']) }}>{!! $trazos !!}</svg>
