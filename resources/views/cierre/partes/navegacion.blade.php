{{--
    Navegación entre las pantallas del cierre de un proyecto (spec 009, FR-018; research D-14).
    $actual: clave de la pantalla actual, que no lleva enlace (aria-current), así se sabe dónde se está.
    Desde el detalle del proyecto se llega con cierre.partes.enlaces-proyecto (FR-020; docs/contratos.md §8).
--}}
@php
    $pantallas = [
        'resumen' => ['Resumen', route('cierre.resumen', $proyecto)],
        'aceptacion' => ['Aceptación formal', route('cierre.aceptacion.show', $proyecto)],
        'informe' => ['Informe final', route('cierre.informe.show', $proyecto)],
        'lecciones' => ['Lecciones aprendidas', route('cierre.lecciones.index', $proyecto)],
        'aprobacion' => ['Aprobación del cierre', route('cierre.aprobacion.show', $proyecto)],
        'biblioteca' => ['Biblioteca de lecciones', route('cierre.biblioteca')],
    ];
@endphp

<nav aria-label="Fase de Cierre">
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
