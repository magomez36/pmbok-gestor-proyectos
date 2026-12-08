{{--
    Navegación entre las pantallas de la ejecución de un proyecto (spec 007, FR-022; research D-14).
    $actual: clave de la pantalla actual, que no lleva enlace (aria-current), así se sabe dónde se está.
    Desde el detalle del proyecto se llega con ejecucion.partes.enlaces-proyecto (FR-024; docs/contratos.md §8).
--}}
@php
    $pantallas = [
        'resumen' => ['Resumen', route('ejecucion.resumen', $proyecto)],
        'tareas' => ['Tablero de tareas', route('ejecucion.tareas.index', $proyecto)],
        'hitos' => ['Hitos', route('ejecucion.hitos.index', $proyecto)],
        'trabajo' => ['Horas y costos', route('ejecucion.trabajo.index', $proyecto)],
        'incidentes' => ['Incidentes', route('ejecucion.incidentes.index', $proyecto)],
        'entregables' => ['Entregables al cliente', route('ejecucion.entregables.index', $proyecto)],
    ];
@endphp

<nav aria-label="Fase de Ejecución">
    <ul class="flex flex-wrap gap-x-6 gap-y-2" role="list">
        @foreach ($pantallas as $clave => [$texto, $url])
            <li>
                @if ($clave === $actual)
                    <span aria-current="page" class="font-semibold text-texto">{{ $texto }}</span>
                @else
                    <x-ui.enlace :href="$url">{{ $texto }}</x-ui.enlace>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
