{{-- Lecciones aprendidas en curso (spec 008, historia 5; FR-014). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Lecciones aprendidas',
    'descripcion' => 'Lo que funcionó y lo que hay que mejorar, apuntado cuando ocurre. En el cierre se consolidan para otros proyectos.',
    'actual' => 'lecciones',
])

@if ($gestiona)
    @section('acciones')
        <x-formulario.boton :href="route('control.lecciones.create', $proyecto)">Registrar una lección</x-formulario.boton>
    @endsection
@endif

@section('control')
    <x-ui.tabla id="lecciones" :vacia="$lecciones->isEmpty()" :titulo="$lecciones->total().($lecciones->total() === 1 ? ' lección' : ' lecciones').', de la más reciente a la más antigua'">
        <x-slot:cabecera>
            <th scope="col">Lección</th>
            <th scope="col">Tipo</th>
            <th scope="col">Categoría y fase</th>
            <th scope="col">Recomendación</th>
            <th scope="col">Registrada</th>
            @if ($gestiona)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>
        @foreach ($lecciones as $leccion)
            <tr>
                <th scope="row">{{ $leccion->titulo }}</th>
                <td><x-ui.insignia :tipo="$leccion->es_positiva ? 'exito' : 'advertencia'">{{ $leccion->es_positiva ? 'Funcionó' : 'Mejorar' }}</x-ui.insignia></td>
                <td>{{ $categorias[$leccion->categoria] ?? $leccion->categoria }} · {{ $leccion->fase->etiqueta() }}</td>
                <td>{{ $leccion->recomendacion }}</td>
                <td><x-ui.fecha :valor="$leccion->registrada_en" formato="fecha" /> · {{ $leccion->registrada_por['nombre'] }}</td>
                @if ($gestiona)
                    <td>
                        @if ($leccion->consolidada)
                            Consolidada
                        @else
                            <x-ui.enlace :href="route('control.lecciones.edit', [$proyecto, $leccion->id])">Editar<span class="sr-only">: {{ $leccion->titulo }}</span></x-ui.enlace>
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach
        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay lecciones aprendidas.">Registra la primera en cuanto algo salga especialmente bien o mal: al final del proyecto se olvidan los detalles.</x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
    <x-ui.paginacion :paginador="$lecciones" />
@endsection
