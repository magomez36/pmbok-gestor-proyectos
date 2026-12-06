{{--
    Tarjeta (docs/sistema-de-diseno.md → "Tarjeta"): agrupa contenido relacionado sobre la superficie.
    Con titulo se pinta como <section> con su encabezado (nivel 2 por defecto; nivel="3" dentro de otra sección).
    Slots opcionales: acciones (pie de la tarjeta).
    Uso: <x-ui.tarjeta titulo="Estado de la cuenta"> … <x-slot:acciones> … </x-slot:acciones></x-ui.tarjeta>
--}}
@props(['titulo' => null, 'nivel' => 2, 'id' => null])

@php
    $idTitulo = $titulo ? ($id ?? 'tarjeta-'.\Illuminate\Support\Str::slug($titulo)) : null;
    $etiquetaTitulo = 'h'.max(2, min(6, (int) $nivel));
@endphp

<{{ $titulo ? 'section' : 'div' }} @if ($idTitulo) aria-labelledby="{{ $idTitulo }}" @endif
    {{ $attributes->merge(['class' => 'flex flex-col gap-4 rounded-tarjeta border border-borde bg-superficie p-5 shadow-tarjeta']) }}>
    @if ($titulo)
        <{{ $etiquetaTitulo }} id="{{ $idTitulo }}" class="text-titulo-tarjeta font-semibold text-texto">{{ $titulo }}</{{ $etiquetaTitulo }}>
    @endif

    <div class="flex flex-col gap-3">{{ $slot }}</div>

    @isset($acciones)
        <div class="flex flex-wrap items-center gap-4 border-t border-borde pt-4">{{ $acciones }}</div>
    @endisset
</{{ $titulo ? 'section' : 'div' }}>
