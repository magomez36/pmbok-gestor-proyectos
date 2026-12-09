{{-- Lecciones aprendidas del proyecto por fase y su consolidación (spec 009, historia 3; FR-009, FR-010). --}}
@extends('cierre.partes.pagina', [
    'titulo' => 'Lecciones aprendidas',
    'descripcion' => 'Todas las lecciones del proyecto, por fase. Al consolidarlas quedan fijadas y, cuando se cierre el proyecto, pasan a la biblioteca del portafolio.',
    'actual' => 'lecciones',
])

@if ($editable)
    @section('acciones')
        <x-formulario.boton variante="secundario" :href="route('control.lecciones.create', $proyecto)">Registrar una lección de cierre</x-formulario.boton>
    @endsection
@endif

@section('cierre')
    @include('cierre.partes.registro', ['registro' => $registro, 'titulo' => 'Lecciones consolidadas'])

    @if ($total === 0)
        <x-ui.estado-vacio titulo="Todavía no hay lecciones aprendidas">
            Las lecciones se registran durante el seguimiento y en el cierre, con la pantalla de lecciones aprendidas. Hace falta al menos una para consolidarlas.
        </x-ui.estado-vacio>
    @else
        <p>{{ $total }} {{ $total === 1 ? 'lección' : 'lecciones' }}: {{ $sinConsolidar }} sin consolidar.</p>

        @foreach ($grupos as $grupo)
            <x-ui.tabla :id="'lecciones-'.$grupo['fase']->value" :titulo="$grupo['fase']->etiqueta().': '.$grupo['lecciones']->count().' lecciones, de la más antigua a la más reciente.'">
                <x-slot:cabecera>
                    <th scope="col">Lección</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">Recomendación</th>
                    <th scope="col">Estado</th>
                </x-slot:cabecera>

                @foreach ($grupo['lecciones'] as $leccion)
                    <tr>
                        <th scope="row">{{ $leccion->titulo }}</th>
                        <td><x-ui.insignia :tipo="$leccion->es_positiva ? 'exito' : 'advertencia'">{{ $leccion->es_positiva ? 'Lo que funcionó' : 'Lo que mejorar' }}</x-ui.insignia></td>
                        <td>{{ $categorias[$leccion->categoria] ?? $leccion->categoria }}</td>
                        <td>{{ $leccion->recomendacion }}</td>
                        <td><x-ui.insignia :tipo="$leccion->consolidada ? 'exito' : 'informacion'">{{ $leccion->consolidada ? 'Consolidada' : 'Sin consolidar' }}</x-ui.insignia></td>
                    </tr>
                @endforeach
            </x-ui.tabla>
        @endforeach

        @if ($editable)
            <x-ui.confirmacion titulo="¿Consolidar las lecciones aprendidas?" :action="route('cierre.lecciones.consolidar', $proyecto)"
                confirmar="Sí, consolidar las lecciones" disparador="Consolidar las lecciones…" id="consolidar-lecciones">
                <ul>
                    <li>Las {{ $total }} lecciones del proyecto quedarán consolidadas y ya no se podrán editar.</li>
                    <li>Si después se registra otra lección, habrá que volver a consolidarlas.</li>
                </ul>
            </x-ui.confirmacion>
        @endif
    @endif
@endsection
