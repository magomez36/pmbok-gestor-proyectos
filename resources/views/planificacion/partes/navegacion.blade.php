{{--
    Navegación entre las pantallas de la planificación de un proyecto (spec 006, FR-030; research D-17).
    $actual: clave de la pantalla actual, que no lleva enlace (aria-current), así se sabe dónde se está.
    Desde el detalle del proyecto se llega con planificacion.partes.enlaces-proyecto (FR-032; docs/contratos.md §8).
--}}
@php
    $pantallas = [
        'resumen' => ['Resumen', route('planificacion.resumen', $proyecto)],
        'enfoque' => ['Enfoque', route('planificacion.enfoque.edit', $proyecto)],
        'equipo' => ['Equipo', route('planificacion.equipo.index', $proyecto)],
        'alcance' => ['Alcance', route('planificacion.alcance.index', $proyecto)],
        'cronograma' => ['Cronograma', route('planificacion.cronograma.index', $proyecto)],
        'presupuesto' => ['Presupuesto', route('planificacion.presupuesto.index', $proyecto)],
        'raci' => ['Matriz RACI', route('planificacion.raci.index', $proyecto)],
        'riesgos' => ['Riesgos', route('planificacion.riesgos.index', $proyecto)],
        'comunicaciones' => ['Comunicaciones', route('planificacion.comunicaciones.index', $proyecto)],
        'criterios' => ['Calidad y aceptación', route('planificacion.criterios.index', $proyecto)],
    ];
@endphp

<nav aria-label="Fase de Planificación">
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
