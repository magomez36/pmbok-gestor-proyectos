{{--
    Registro de incidentes (spec 007, historia 4; FR-015 a FR-017). Primero los no cerrados por prioridad, después los
    cerrados; la prioridad y el estado van siempre en texto.
--}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Registro de incidentes',
    'descripcion' => 'Problemas del proyecto con su prioridad, responsable y resolución. Los incidentes no se eliminan: se cierran.',
    'actual' => 'incidentes',
])

@php
    use App\Models\Enums\EstadoIncidente;
    use App\Models\Enums\PrioridadIncidente;
    use App\Services\Planificacion\EntregablesPlanificacion as E;
    $insigniaPrioridad = fn (PrioridadIncidente $prioridad) => match ($prioridad) {
        PrioridadIncidente::Critica => 'error',
        PrioridadIncidente::Alta => 'advertencia',
        default => 'neutro',
    };
@endphp

@section('acciones')
    @if ($editable && $incidentes->isNotEmpty())
        <x-formulario.boton :href="route('ejecucion.incidentes.create', $proyecto)">Registrar un incidente</x-formulario.boton>
    @endif
@endsection

@section('ejecucion')
    @if ($incidentes->isNotEmpty())
        <x-ui.indicadores>
            <x-ui.indicador etiqueta="Incidentes abiertos o en proceso" :valor="$cifras['incidentesAbiertos']" />
            <x-ui.indicador etiqueta="Abiertos reportados por el cliente" :valor="$cifras['incidentesCliente']" />
        </x-ui.indicadores>
    @endif

    <x-ui.tabla id="incidentes" :vacia="$incidentes->isEmpty()" :titulo="E::plural($incidentes->count(), 'incidente', 'incidentes').': primero los no cerrados, de mayor a menor prioridad'">
        <x-slot:cabecera>
            <th scope="col">Código</th>
            <th scope="col">Título</th>
            <th scope="col">Prioridad</th>
            <th scope="col">Estado</th>
            <th scope="col">Responsable</th>
            <th scope="col">Tarea</th>
            <th scope="col">Reportado</th>
            <th scope="col">Resolución</th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($incidentes as $incidente)
            <tr>
                <th scope="row">{{ $incidente->codigo }}</th>
                <td>{{ $incidente->titulo }}</td>
                <td><x-ui.insignia :tipo="$insigniaPrioridad($incidente->prioridad)">{{ $incidente->prioridad->etiqueta() }}</x-ui.insignia></td>
                <td>{{ $incidente->estado->etiqueta() }}</td>
                <td>{{ $miembros[$incidente->responsable_miembro_id] ?? '—' }}</td>
                <td>{{ $tareas[$incidente->tarea_id] ?? '—' }}</td>
                <td><x-ui.fecha :valor="$incidente->reportado_en" />{{ $incidente->reportado_por_cliente ? ', por el cliente' : ', por el equipo' }}</td>
                <td>
                    @if ($incidente->resuelto_en)
                        <x-ui.fecha :valor="$incidente->resuelto_en" />: {{ $incidente->resolucion }}
                    @else
                        —
                    @endif
                </td>
                @if ($editable)
                    <td><x-ui.enlace :href="route('ejecucion.incidentes.edit', [$proyecto, $incidente->id])">Gestionar<span class="sr-only"> {{ $incidente->codigo }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay incidentes registrados.">
                Registra los problemas que surjan durante el trabajo, con su prioridad y su responsable, y anota cómo se resuelven.
                @if ($editable)
                    <x-slot:acciones>
                        <x-formulario.boton :href="route('ejecucion.incidentes.create', $proyecto)">Registrar el primer incidente</x-formulario.boton>
                    </x-slot:acciones>
                @endif
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
