{{--
    Semáforo de los CMI (docs/sistema-de-diseno.md → "Semáforo"; specs 005, 008 y 010).
    estado: verde | amarillo | rojo. Cada estado tiene una forma distinta (● ▲ ■), así que se distingue sin ver el color,
    y el lector de pantalla oye "Semáforo verde:" antes del texto. El slot explica el estado ("CPI 1,05 · dentro del plan").
    Uso: <x-ui.semaforo estado="amarillo">SPI 0,92 · en riesgo</x-ui.semaforo>
--}}
@props(['estado'])

@php
    [$estilos, $colorForma, $forma, $nombre] = match ($estado) {
        'verde' => ['border-semaforo-verde bg-semaforo-verde-suave text-semaforo-verde-texto', 'text-semaforo-verde', '●', 'verde'],
        'amarillo' => ['border-semaforo-amarillo bg-semaforo-amarillo-suave text-semaforo-amarillo-texto', 'text-semaforo-amarillo', '▲', 'amarillo'],
        'rojo' => ['border-semaforo-rojo bg-semaforo-rojo-suave text-semaforo-rojo-texto', 'text-semaforo-rojo', '■', 'rojo'],
        default => throw new \InvalidArgumentException("Estado de semáforo desconocido: {$estado}. Usa verde, amarillo o rojo."),
    };
@endphp

<span {{ $attributes->merge(['class' => 'insignia inline-flex items-center gap-1.5 whitespace-nowrap rounded-insignia border px-2.5 py-0.5 text-pequeno font-semibold '.$estilos]) }}>
    <span aria-hidden="true" class="{{ $colorForma }}">{{ $forma }}</span>
    <span class="sr-only">Semáforo {{ $nombre }}: </span>{{ $slot }}
</span>
