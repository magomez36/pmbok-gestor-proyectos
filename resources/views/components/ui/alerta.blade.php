{{--
    Alerta (docs/sistema-de-diseno.md → "Alerta"): mensaje destacado de éxito, advertencia, error o información.
    No depende solo del color: lleva icono y un prefijo para lectores de pantalla ("Correcto:", "Atención:"…).
    anunciar: "status" para un aviso que debe leerse sin mover el foco, "alert" para un error urgente; por defecto no se anuncia
    (el layout ya anuncia los avisos de sesión).
    Uso: <x-ui.alerta tipo="advertencia" titulo="Faltan entregables">Sube el acta antes de avanzar.</x-ui.alerta>
--}}
@props(['tipo' => 'informacion', 'titulo' => null, 'anunciar' => null])

@php
    [$estilos, $icono, $prefijo] = match ($tipo) {
        'exito' => ['border-exito bg-exito-suave', '✓', 'Correcto: '],
        'advertencia' => ['border-advertencia bg-advertencia-suave', '!', 'Atención: '],
        'error' => ['border-error bg-error-suave', '▲', 'Error: '],
        default => ['border-informacion bg-informacion-suave', 'i', 'Información: '],
    };
    $colorTexto = match ($tipo) {
        'exito' => 'text-exito',
        'advertencia' => 'text-advertencia',
        'error' => 'text-error',
        default => 'text-informacion',
    };
@endphp

<div @if ($anunciar) role="{{ $anunciar }}" @endif {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-tarjeta border-l-4 border-y border-r p-4 text-texto '.$estilos]) }}>
    <span aria-hidden="true" class="flex size-6 shrink-0 items-center justify-center rounded-insignia border-2 font-bold {{ $colorTexto }}">{{ $icono }}</span>
    <div class="flex flex-col gap-1">
        @if ($titulo)
            <p class="font-semibold {{ $colorTexto }}"><span class="sr-only">{{ $prefijo }}</span>{{ $titulo }}</p>
            <div>{{ $slot }}</div>
        @else
            <div class="font-medium"><span class="sr-only">{{ $prefijo }}</span>{{ $slot }}</div>
        @endif
    </div>
</div>
