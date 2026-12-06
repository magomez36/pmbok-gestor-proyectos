{{--
    Barra de filtros (docs/sistema-de-diseno.md → "Barra de filtros"; Modern Web Guidance "forms": <search> + GET).
    Los campos van en fila y bajan a la línea siguiente cuando no caben (escritorio: una o dos filas; tableta: dos columnas).
    Usa dentro x-formulario.campo (type="search"), x-formulario.seleccion y x-formulario.fecha.
    - etiqueta: nombre accesible del formulario ("Filtrar usuarios").
    - activos: si hay algún filtro aplicado; entonces aparece "Quitar filtros", que lleva a la url de limpiar (por defecto, action).
    Uso:
    <x-ui.barra-filtros :action="route('usuarios.index')" etiqueta="Filtrar usuarios" :activos="$hayFiltros">
        <x-formulario.campo name="buscar" type="search" label="Buscar" :value="$filtros['buscar'] ?? ''" />
    </x-ui.barra-filtros>
--}}
@props(['action', 'etiqueta', 'activos' => false, 'limpiar' => null])

<search {{ $attributes->merge(['class' => 'block']) }}>
    <form method="GET" action="{{ $action }}" aria-label="{{ $etiqueta }}"
          class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,14rem),1fr))] items-start gap-4 rounded-tarjeta border border-borde bg-superficie p-4 shadow-tarjeta">
        {{ $slot }}
        <div class="flex flex-wrap items-center gap-4 self-end">
            <x-formulario.boton variante="secundario">Filtrar</x-formulario.boton>
            @if ($activos)
                <x-ui.enlace :href="$limpiar ?? $action" class="inline-flex min-h-11 items-center">Quitar filtros</x-ui.enlace>
            @endif
        </div>
    </form>
</search>
