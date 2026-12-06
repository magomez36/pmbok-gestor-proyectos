{{--
    Accesos rápidos (docs/sistema-de-diseno.md → "Accesos rápidos"): rejilla de x-ui.acceso-rapido que se reparte sola
    (5 por fila en escritorio, 3 en tableta). Ponla dentro de una sección con su título.
    Uso: <x-ui.accesos-rapidos><x-ui.acceso-rapido … /></x-ui.accesos-rapidos>
--}}
<ul {{ $attributes->merge(['class' => 'grid grid-cols-[repeat(auto-fill,minmax(min(100%,14rem),1fr))] gap-4']) }}>
    {{ $slot }}
</ul>
