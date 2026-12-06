{{--
    Selector de tema (docs/sistema-de-diseno.md → "Modo oscuro"): Claro, Oscuro o Sistema (sigue al sistema operativo;
    la opción dice cuál está activo, p. ej. "Sistema (oscuro)"). Lo pinta el layout en el encabezado; ninguna vista lo usa.
    Recuerda la elección en este navegador (localStorage) y se aplica sin parpadeo con layouts/partes/esquema-color.
    Necesita JavaScript (resources/js/tema.js): sin él no se muestra y la página sigue al sistema operativo.
--}}
@props(['id' => 'selector-tema'])

<div data-selector-tema {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <label for="{{ $id }}" class="text-pequeno font-medium text-texto-secundario">Tema</label>
    <select id="{{ $id }}" autocomplete="off"
        class="min-h-11 rounded-control border border-borde-control bg-superficie px-3 py-1 text-texto focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco">
        <option value="sistema">Sistema</option>
        <option value="light">Claro</option>
        <option value="dark">Oscuro</option>
    </select>
</div>
