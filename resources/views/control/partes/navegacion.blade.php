{{--
    Navegación entre las pantallas de Seguimiento y control (spec 008, research D-14). $actual: clave de la pantalla.
    Desde el detalle del proyecto se llega con control.partes.enlaces-proyecto.
--}}
@php
    $pantallas = [
        'valor-ganado' => ['Valor ganado', route('control.valor-ganado.show', $proyecto)],
        'cambios' => ['Solicitudes de cambio', route('control.cambios.index', $proyecto)],
        'lineas-base' => ['Líneas base', route('control.lineas-base.index', $proyecto)],
        'riesgos' => ['Riesgos', route('control.riesgos.index', $proyecto)],
        'lecciones' => ['Lecciones aprendidas', route('control.lecciones.index', $proyecto)],
    ];
@endphp

<nav aria-label="Seguimiento y control">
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
