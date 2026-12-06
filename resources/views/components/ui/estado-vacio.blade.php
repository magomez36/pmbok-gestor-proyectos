{{--
    Estado vacío (docs/sistema-de-diseno.md → "Estado vacío"; prompt.md §5): explica por qué no hay nada y qué hacer.
    titulo: qué pasa ("Todavía no hay usuarios"). Slot: por qué o qué ocurrirá. acciones: el siguiente paso (botón o enlace).
    Uso:
    <x-ui.estado-vacio titulo="Todavía no hay usuarios">
        Crea la primera cuenta para empezar.
        <x-slot:acciones><x-formulario.boton :href="route('usuarios.create')">Crear el primer usuario</x-formulario.boton></x-slot:acciones>
    </x-ui.estado-vacio>
--}}
@props(['titulo'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-start gap-3 rounded-tarjeta border border-dashed border-borde-control bg-superficie p-6']) }}>
    <p class="text-titulo-tarjeta font-semibold text-texto">{{ $titulo }}</p>
    @if ($slot->isNotEmpty())
        <div class="max-w-lectura text-texto-secundario">{{ $slot }}</div>
    @endif
    @isset($acciones)
        <div class="flex flex-wrap items-center gap-4">{{ $acciones }}</div>
    @endisset
</div>
