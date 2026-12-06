{{--
    Bienvenida (docs/sistema-de-diseno.md → "Bienvenida"): cabecera de la pantalla de inicio, en lugar de
    x-ui.encabezado-pagina. Lleva el nombre de la sección, el saludo con el nombre de la persona (el <h1>), su rol,
    la fecha de hoy en la zona de presentación y una frase de qué puede hacer desde aquí (slot).
    nivel: nivel del encabezado (1 por defecto; el catálogo usa otro). fecha: hoy si no se indica.
    Uso:
    <x-ui.bienvenida seccion="Panel de la PMO" :nombre="$usuario->name" :rol="$usuario->rol->etiqueta()">
        Desde aquí gestionas las cuentas del equipo y revisas la bitácora.
    </x-ui.bienvenida>
--}}
@props(['seccion', 'nombre', 'rol', 'fecha' => null, 'nivel' => 1, 'id' => null])

@php($etiqueta = 'h'.max(1, min(6, (int) $nivel)))

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3 rounded-tarjeta border border-s-4 border-borde border-s-primario bg-superficie bg-linear-110/srgb from-primario-suave to-superficie to-55% p-6 shadow-tarjeta sm:p-8']) }}>
    <hgroup class="flex flex-col gap-2">
        <p class="text-pequeno font-semibold tracking-wide text-primario uppercase">{{ $seccion }}</p>
        <{{ $etiqueta }} @if ($id) id="{{ $id }}" @endif class="text-titulo-pagina font-bold text-texto">Hola, {{ $nombre }}</{{ $etiqueta }}>
    </hgroup>
    <p class="flex flex-wrap items-center gap-x-3 gap-y-2 text-texto-secundario">
        <x-ui.insignia tipo="primario"><span class="sr-only">Rol: </span>{{ $rol }}</x-ui.insignia>
        <x-ui.fecha :valor="$fecha ?? \App\Support\Fechas::ahora()" formato="larga" />
    </p>
    @if ($slot->isNotEmpty())
        <p class="max-w-lectura text-texto-secundario">{{ $slot }}</p>
    @endif
</div>
