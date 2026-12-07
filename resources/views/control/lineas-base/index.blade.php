{{-- Historial de versiones de las líneas base (spec 008, historia 3; FR-011). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Líneas base',
    'descripcion' => 'Lo aprobado en alcance, cronograma y costo, con todas sus versiones. Solo cambian con una solicitud de cambio aprobada.',
    'actual' => 'lineas-base',
])

@section('control')
    <x-ui.tabla id="versiones" :vacia="$versiones->isEmpty()" :titulo="$versiones->count().($versiones->count() === 1 ? ' versión' : ' versiones').', por línea base y de la más reciente a la más antigua'">
        <x-slot:cabecera>
            <th scope="col">Versión</th>
            <th scope="col">Estado</th>
            <th scope="col">Aprobada</th>
            <th scope="col">Origen</th>
        </x-slot:cabecera>
        @foreach ($versiones as $version)
            <tr>
                <th scope="row"><x-ui.enlace :href="route('control.lineas-base.show', [$proyecto, $version->id])">{{ $version->tipo->etiqueta() }}, versión {{ $version->version }}</x-ui.enlace></th>
                <td><x-ui.insignia :tipo="$version->vigente ? 'exito' : 'neutro'">{{ $version->vigente ? 'Vigente' : 'Anterior' }}</x-ui.insignia></td>
                <td><x-ui.fecha :valor="$version->aprobada_en" formato="fecha" /> · {{ $version->aprobada_por['nombre'] }}</td>
                <td>
                    @if ($version->solicitudCambio)
                        <x-ui.enlace :href="route('control.cambios.show', [$proyecto, $version->solicitudCambio->id])">{{ $version->solicitudCambio->codigo }} · {{ $version->solicitudCambio->titulo }}</x-ui.enlace>
                    @else
                        Planificación inicial
                    @endif
                </td>
            </tr>
        @endforeach
        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay líneas base.">Se aprueban al terminar la Planificación y sirven para medir el avance y controlar los cambios.</x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
