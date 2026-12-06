{{--
    Confirmación de una acción destructiva (docs/sistema-de-diseno.md → "Confirmación"; Modern Web Guidance "dialog").
    Explica las consecuencias, pone el foco en la opción segura (Cancelar) y usa el botón de peligro para confirmar.

    Dos modos:
    - Página (sin disparador): la confirmación es el contenido de una página propia (GET → formulario POST). Funciona sin
      JavaScript y en cualquier navegador; úsalo cuando la acción sea grave o irreversible. cancelar = url de vuelta.
    - Diálogo (con disparador): un botón de peligro abre un <dialog> modal nativo (command="show-modal"). Esc cierra.

    Props: titulo, action, metodo (POST por defecto; DELETE/PUT/PATCH se simulan), confirmar (texto del botón),
    cancelar (url, modo página), disparador (texto del botón que abre el diálogo), id (único en la página).
    Slot: las consecuencias, normalmente una lista.
    Uso: <x-ui.confirmacion titulo="¿Eliminar el riesgo R-03?" :action="route('riesgos.destroy', $r)" metodo="DELETE"
             confirmar="Sí, eliminar el riesgo" disparador="Eliminar…" id="eliminar-r03"><p>No se puede deshacer.</p></x-ui.confirmacion>
--}}
@props([
    'titulo',
    'action',
    'confirmar',
    'metodo' => 'POST',
    'cancelar' => null,
    'disparador' => null,
    'id' => 'confirmacion',
])

@php
    $metodo = strtoupper($metodo);
    $esDialogo = $disparador !== null;
@endphp

@if ($esDialogo)
    <x-formulario.boton variante="peligro" type="button" command="show-modal" commandfor="{{ $id }}">{{ $disparador }}</x-formulario.boton>

    <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-titulo"
            class="m-auto w-[calc(100%-2rem)] max-w-lectura rounded-tarjeta border border-borde bg-superficie p-0 text-texto shadow-dialogo">
@endif

<div {{ $attributes->merge(['class' => 'flex max-w-lectura flex-col gap-4 '.($esDialogo ? 'p-6' : 'rounded-tarjeta border-2 border-error bg-superficie p-6 shadow-tarjeta')]) }}>
    <h1 id="{{ $id }}-titulo" class="flex items-start gap-3 text-titulo-pagina font-bold text-texto">
        <span aria-hidden="true" class="mt-1 flex size-7 shrink-0 items-center justify-center rounded-insignia border-2 border-error text-cuerpo text-error">!</span>
        <span>{{ $titulo }}</span>
    </h1>

    <div class="flex flex-col gap-2 text-texto [&_ul]:list-disc [&_ul]:space-y-1 [&_ul]:ps-5">{{ $slot }}</div>

    <form method="POST" action="{{ $action }}" class="flex flex-wrap items-center gap-4 pt-2">
        @csrf
        @if ($metodo !== 'POST')
            @method($metodo)
        @endif

        @if ($esDialogo)
            <x-formulario.boton variante="secundario" type="button" command="close" commandfor="{{ $id }}" autofocus>Cancelar</x-formulario.boton>
        @else
            <x-formulario.boton variante="secundario" :href="$cancelar ?? url()->previous()" autofocus>Cancelar</x-formulario.boton>
        @endif
        <x-formulario.boton variante="peligro">{{ $confirmar }}</x-formulario.boton>
    </form>
</div>

@if ($esDialogo)
    </dialog>
@endif
