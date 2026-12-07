{{--
    Navegación entre las pantallas de la fase de Inicio de un proyecto (spec 004, FR-018; research D-15).
    $actual: 'acta' o 'interesados'. La pantalla actual no lleva enlace (aria-current), así se sabe dónde se está.
    Desde el detalle del proyecto se llega con inicio.partes.enlaces-proyecto (FR-020; docs/contratos.md §8).
--}}
@php
    $pantallas = [
        'acta' => ['Acta de constitución', route('inicio.acta.show', $proyecto)],
        'interesados' => ['Interesados y matriz de poder e interés', route('inicio.interesados.index', $proyecto)],
    ];
@endphp

<nav aria-label="Fase de Inicio">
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
