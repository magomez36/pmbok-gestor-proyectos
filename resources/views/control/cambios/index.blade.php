{{-- Solicitudes de cambio de un proyecto (spec 008, historia 2). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Solicitudes de cambio',
    'descripcion' => 'Todo cambio en el alcance, el cronograma o el costo aprobados se registra, se analiza y se decide aquí.',
    'actual' => 'cambios',
])

@php($puedeRegistrar = $gestiona && $sinLineasBase === null)

@if ($puedeRegistrar)
    @section('acciones')
        <x-formulario.boton :href="route('control.cambios.create', $proyecto)">Registrar una solicitud</x-formulario.boton>
    @endsection
@endif

@section('control')
    <x-ui.tabla id="solicitudes" :vacia="$solicitudes->isEmpty()" :titulo="$solicitudes->total().($solicitudes->total() === 1 ? ' solicitud' : ' solicitudes').', de la más reciente a la más antigua'">
        <x-slot:cabecera>
            <th scope="col">Solicitud</th>
            <th scope="col">Estado</th>
            <th scope="col">Líneas base afectadas</th>
            <th scope="col">Registrada</th>
        </x-slot:cabecera>
        @foreach ($solicitudes as $solicitud)
            <tr>
                <th scope="row"><x-ui.enlace :href="route('control.cambios.show', [$proyecto, $solicitud->id])">{{ $solicitud->codigo }} · {{ $solicitud->titulo }}</x-ui.enlace></th>
                <td>@include('control.partes.estado-cambio', ['estado' => $solicitud->estado])</td>
                <td>{{ collect($solicitud->lineas_afectadas)->map(fn ($linea) => $linea->etiqueta())->implode(', ') ?: 'Sin analizar' }}</td>
                <td><x-ui.fecha :valor="$solicitud->solicitada_en" formato="fecha" /></td>
            </tr>
        @endforeach
        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay solicitudes de cambio.">
                {{ $sinLineasBase ?? 'Cuando alguien pida cambiar lo aprobado, regístralo aquí para analizar su impacto antes de decidir.' }}
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
    <x-ui.paginacion :paginador="$solicitudes" />
@endsection
