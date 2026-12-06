{{--
    Acceso rápido (docs/sistema-de-diseno.md → "Accesos rápidos"; Modern Web Guidance, "card"): tarjeta con icono,
    título y una frase, dentro de x-ui.accesos-rapidos. Toda la tarjeta lleva al destino: el enlace del título se
    estira sobre ella y el foco y el hover se dibujan en la tarjeta.
    Sin href es algo que llegará más adelante: tarjeta gris, sin enlace y con la insignia "Próximamente".
    icono: un nombre de x-ui.icono. nivel: nivel del título (3 por defecto, dentro de una sección con <h2>).
    Uso: <x-ui.acceso-rapido titulo="Usuarios" icono="usuarios" :href="route('usuarios.index')">Crea cuentas y asigna roles.</x-ui.acceso-rapido>
--}}
@props(['titulo', 'icono', 'href' => null, 'nivel' => 3])

@php($etiqueta = 'h'.max(2, min(6, (int) $nivel)))

<li class="flex">
    @if ($href)
        <article {{ $attributes->merge(['class' => 'relative flex flex-1 flex-col gap-3 rounded-tarjeta border border-borde bg-superficie p-5 shadow-tarjeta transicion-suave has-[a:hover]:border-primario has-[a:hover]:shadow-realce has-[a:focus-visible]:outline-3 has-[a:focus-visible]:outline-offset-2 has-[a:focus-visible]:outline-foco']) }}>
            <span class="flex size-11 items-center justify-center rounded-control bg-primario-suave bg-linear-135/srgb from-primario-suave to-[color-mix(in_srgb,var(--color-primario)_22%,var(--color-primario-suave))] text-primario"><x-ui.icono :nombre="$icono" /></span>
            <{{ $etiqueta }} class="text-titulo-tarjeta font-semibold">
                <a href="{{ $href }}" class="text-enlace underline-offset-4 after:absolute after:inset-0 hover:underline focus-visible:outline-none">{{ $titulo }}</a>
            </{{ $etiqueta }}>
            @if ($slot->isNotEmpty())
                <p class="text-pequeno text-texto-secundario">{{ $slot }}</p>
            @endif
        </article>
    @else
        <article {{ $attributes->merge(['class' => 'relative flex flex-1 flex-col gap-3 rounded-tarjeta border border-dashed border-borde-control bg-superficie-alterna p-5']) }}>
            <span class="flex size-11 items-center justify-center rounded-control bg-superficie text-texto-secundario"><x-ui.icono :nombre="$icono" /></span>
            <{{ $etiqueta }} class="text-titulo-tarjeta font-semibold text-texto">{{ $titulo }}</{{ $etiqueta }}>
            {{-- Después del título en el orden de lectura; arriba a la derecha en pantalla. --}}
            <x-ui.insignia class="absolute end-5 top-5">Próximamente</x-ui.insignia>
            @if ($slot->isNotEmpty())
                <p class="text-pequeno text-texto-secundario">{{ $slot }}</p>
            @endif
        </article>
    @endif
</li>
