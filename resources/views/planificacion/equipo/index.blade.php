{{-- Equipo del proyecto (spec 006, historia 1; FR-005; contracts/rutas-http.md → equipo). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Equipo del proyecto',
    'descripcion' => 'Personas que trabajan en el proyecto: serán responsables de actividades, riesgos y comunicaciones, y aparecen en la matriz RACI.',
    'actual' => 'equipo',
])

@section('acciones')
    @if ($editable && $miembros->isNotEmpty())
        <x-formulario.boton :href="route('planificacion.equipo.create', $proyecto)">Registrar un miembro</x-formulario.boton>
    @endif
@endsection

@section('planificacion')
    <x-ui.tabla id="equipo" :vacia="$miembros->isEmpty()"
        :titulo="App\Services\Planificacion\EntregablesPlanificacion::plural($miembros->count(), 'miembro del equipo', 'miembros del equipo').', ordenados por nombre'">
        <x-slot:cabecera>
            <th scope="col">Nombre</th>
            <th scope="col">Rol</th>
            <th scope="col">Dedicación</th>
            <th scope="col">Costo por hora</th>
            <th scope="col">Incorporación</th>
            <th scope="col">Baja</th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($miembros as $miembro)
            <tr>
                <th scope="row">{{ $miembro->nombre }}@if ($miembro->correo)<br><span class="font-normal text-texto-secundario">{{ $miembro->correo }}</span>@endif</th>
                <td>{{ $miembro->rol }}</td>
                <td>{{ $miembro->dedicacion_porcentaje }} %</td>
                <td>{{ App\Support\Dinero::formatear($miembro->costo_hora_centavos) }}</td>
                <td><x-ui.fecha :valor="App\Services\Inicio\FechasInicio::diaVisible($miembro->fecha_alta)" formato="fecha" /></td>
                <td><x-ui.fecha :valor="App\Services\Inicio\FechasInicio::diaVisible($miembro->fecha_baja)" formato="fecha" vacio="—" /></td>
                @if ($editable)
                    <td><x-ui.enlace :href="route('planificacion.equipo.edit', [$proyecto, $miembro->id])">Editar<span class="sr-only"> a {{ $miembro->nombre }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay miembros en el equipo.">
                Registra a las personas del equipo para asignarles actividades, riesgos y sus roles en la matriz RACI.
                @if ($editable)
                    <x-slot:acciones>
                        <x-formulario.boton :href="route('planificacion.equipo.create', $proyecto)">Registrar el primer miembro</x-formulario.boton>
                    </x-slot:acciones>
                @endif
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
