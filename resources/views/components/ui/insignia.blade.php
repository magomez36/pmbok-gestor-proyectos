{{--
    Insignia de estado (docs/sistema-de-diseno.md → "Insignia"): una etiqueta corta como "Activo" o "Borrador".
    El texto siempre dice el estado; el color solo lo refuerza. Tipos: neutro, primario, exito, advertencia, error, informacion.
    Para el semáforo de los CMI usa x-ui.semaforo.
    Uso: <x-ui.insignia tipo="exito">Activo</x-ui.insignia>
--}}
@props(['tipo' => 'neutro'])

@php
    $estilos = match ($tipo) {
        'primario' => 'border-primario bg-primario-suave text-primario',
        'exito' => 'border-exito bg-exito-suave text-exito',
        'advertencia' => 'border-advertencia bg-advertencia-suave text-advertencia',
        'error' => 'border-error bg-error-suave text-error',
        'informacion' => 'border-informacion bg-informacion-suave text-informacion',
        default => 'border-borde-control bg-superficie-alterna text-texto',
    };
@endphp

<span {{ $attributes->merge(['class' => 'insignia inline-flex items-center gap-1 whitespace-nowrap rounded-insignia border px-2.5 py-0.5 text-pequeno font-semibold '.$estilos]) }}>{{ $slot }}</span>
