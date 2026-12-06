{{--
    Indicador de progreso del ciclo de vida (docs/sistema-de-diseno.md → "Progreso de fases"; prompt.md §5).
    Lo usará la spec 003 en el hueco @section('progreso-ciclo') del layout. Genérico: no conoce el modelo de fases.
    $pasos: lista de ['etiqueta' => 'Inicio', 'estado' => 'completado'|'actual'|'pendiente', 'url' => opcional, 'detalle' => opcional].
    detalle explica qué falta para avanzar ("Falta aprobar el acta"). El paso actual lleva aria-current="step".
    El estado no depende solo del color: ✓ para completado, número para el resto, borde discontinuo para pendiente
    y el texto "(completada)", "(fase actual)" o "(pendiente)" para lectores de pantalla.
    Se adapta al ancho de su contenedor (no al de la ventana): en fila desde 42rem, en columna por debajo.
    Uso: <x-ui.progreso-fases :pasos="[['etiqueta' => 'Inicio', 'estado' => 'completado'], ['etiqueta' => 'Planificación', 'estado' => 'actual', 'detalle' => 'Falta la línea base de costos']]" />
--}}
@props(['pasos' => [], 'titulo' => 'Progreso del ciclo de vida'])

<nav aria-label="{{ $titulo }}" {{ $attributes->merge(['class' => '@container']) }}>
    <ol class="grid gap-3 @2xl:auto-cols-fr @2xl:grid-flow-col">
        @foreach ($pasos as $paso)
            @php
                $estado = $paso['estado'] ?? 'pendiente';
                [$circulo, $texto, $sufijo] = match ($estado) {
                    'completado' => ['border-primario-hover bg-primario bg-linear-to-b/srgb from-primario to-primario-hover text-texto-invertido', 'text-texto', '(completada)'],
                    'actual' => ['border-primario bg-primario-suave text-primario outline-2 outline-offset-2 outline-primario', 'font-bold text-texto', '(fase actual)'],
                    default => ['border-dashed border-borde-control bg-superficie text-texto-secundario', 'text-texto-secundario', '(pendiente)'],
                };
                $url = $paso['url'] ?? null;
            @endphp
            <li class="flex items-start gap-3">
                <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-insignia border-2 font-bold {{ $circulo }}">
                    {{ $estado === 'completado' ? '✓' : $loop->iteration }}
                </span>
                <span class="flex min-w-0 flex-col gap-0.5 break-words">
                    @if ($url)
                        <a href="{{ $url }}" @if ($estado === 'actual') aria-current="step" @endif class="underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-foco {{ $texto }}">{{ $paso['etiqueta'] }} <span class="sr-only">{{ $sufijo }}</span></a>
                    @else
                        <span @if ($estado === 'actual') aria-current="step" @endif class="{{ $texto }}">{{ $paso['etiqueta'] }} <span class="sr-only">{{ $sufijo }}</span></span>
                    @endif
                    @if (! empty($paso['detalle']))
                        <span class="text-pequeno text-texto-secundario">{{ $paso['detalle'] }}</span>
                    @endif
                </span>
            </li>
        @endforeach
    </ol>
</nav>
