{{--
    Avance del cronograma e hitos (spec 007, historia 2; FR-008, FR-009). El avance y las fechas reales de cada actividad
    se calculan a partir de sus tareas; la spec 008 los usa para el valor ganado.
--}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Avance e hitos',
    'descripcion' => 'El avance de cada actividad es la media de sus tareas; su fecha real de fin, la última de sus tareas cuando todas están hechas. Los hitos se marcan como cumplidos aquí.',
    'actual' => 'hitos',
])

@php($E = App\Services\Planificacion\EntregablesPlanificacion::class)

@section('ejecucion')
    <x-ui.tabla id="avance" titulo="Avance del cronograma" :vacia="$actividades->isEmpty()">
        <x-slot:cabecera>
            <th scope="col">Actividad</th>
            <th scope="col">Planificada</th>
            <th scope="col">Avance</th>
            <th scope="col">Inicio real</th>
            <th scope="col">Fin real</th>
        </x-slot:cabecera>

        @foreach ($actividades as $actividad)
            <tr>
                <th scope="row">{{ $actividad->nombre }}</th>
                <td>@include('ejecucion.partes.dia', ['dia' => $actividad->inicio_planificado]) a @include('ejecucion.partes.dia', ['dia' => $actividad->fin_planificado])</td>
                <td>{{ $actividad->porcentaje_avance ?? 0 }} %</td>
                <td>@include('ejecucion.partes.dia', ['dia' => $actividad->inicio_real, 'vacio' => 'Sin empezar'])</td>
                <td>@include('ejecucion.partes.dia', ['dia' => $actividad->fin_real])</td>
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="El cronograma no tiene actividades.">
                Las actividades se planifican en el cronograma de la fase de Planificación.
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>

    <x-ui.tabla id="hitos" :titulo="$E::plural($hitos->count(), 'hito', 'hitos')" :vacia="$hitos->isEmpty()">
        <x-slot:cabecera>
            <th scope="col">Hito</th>
            <th scope="col">Fecha planificada</th>
            <th scope="col">Estado</th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($hitos as $hito)
            <tr>
                <th scope="row">{{ $hito->nombre }}</th>
                <td>@include('ejecucion.partes.dia', ['dia' => $hito->fin_planificado])</td>
                <td>
                    @if ($hito->hito_cumplido_en)
                        <x-ui.insignia tipo="exito">Cumplido el @include('ejecucion.partes.dia', ['dia' => $hito->hito_cumplido_en])</x-ui.insignia>
                    @else
                        <x-ui.insignia tipo="advertencia">Pendiente</x-ui.insignia>
                    @endif
                </td>
                @if ($editable)
                    <td><x-ui.enlace :href="route('ejecucion.hitos.edit', [$proyecto, $hito->id])">Registrar el cumplimiento<span class="sr-only"> de {{ $hito->nombre }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="El cronograma no tiene hitos.">
                Los hitos se planifican en el cronograma de la fase de Planificación.
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
