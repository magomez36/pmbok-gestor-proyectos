{{-- Resumen de la ejecución: entregables de la fase y cifras clave (spec 007, historia 6; FR-023; contracts/rutas-http.md → resumen). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Ejecución',
    'descripcion' => 'Tareas, horas y costos reales, incidentes y entregables presentados al cliente. El avance y el costo real alimentan el valor ganado de Seguimiento y control.',
    'actual' => 'resumen',
])

@php
    use App\Models\Enums\EstadoTarea;
    use App\Services\Ejecucion\Horas;
    use App\Support\Dinero;
@endphp

@section('ejecucion')
    <x-ui.indicadores>
        <x-ui.indicador etiqueta="Tareas hechas" :valor="$cifras['tareas']['hecha'].' de '.array_sum($cifras['tareas'])">
            {{ $cifras['tareas']['por_hacer'] }} por hacer, {{ $cifras['tareas']['en_progreso'] }} en progreso y {{ $cifras['tareas']['en_revision'] }} en revisión.
        </x-ui.indicador>
        <x-ui.indicador etiqueta="Costo real (AC)" :valor="Dinero::formatear($trabajo['costoReal'])">
            {{ Horas::aTexto($trabajo['horas']) }} h registradas.
            @if ($trabajo['bac'])
                Presupuesto (BAC): {{ Dinero::formatear($trabajo['bac']) }}.
            @endif
        </x-ui.indicador>
        <x-ui.indicador etiqueta="Incidentes abiertos" :valor="$cifras['incidentesAbiertos']">
            {{ $cifras['incidentesCliente'] }} reportados por el cliente.
        </x-ui.indicador>
        <x-ui.indicador etiqueta="Entregables aceptados" :valor="($cifras['entregables']['aceptado'] ?? 0).' de '.array_sum($cifras['entregables'])">
            {{ $cifras['entregables']['presentado'] ?? 0 }} presentados y {{ $cifras['entregables']['rechazado'] ?? 0 }} rechazados.
        </x-ui.indicador>
    </x-ui.indicadores>

    <x-ui.tabla id="entregables-fase" :titulo="$entregables['completos'].' de '.$entregables['total'].' entregables de la Ejecución completos.'">
        <x-slot:cabecera>
            <th scope="col">Entregable</th>
            <th scope="col">Estado</th>
            <th scope="col">Qué falta</th>
            <th scope="col"><span class="sr-only">Pantalla</span></th>
        </x-slot:cabecera>

        @foreach ($entregables['entregables'] as $entregable)
            <tr>
                <th scope="row">{{ $entregable['nombre'] }}@unless ($entregable['obligatorio']) <span class="font-normal text-texto-secundario">(opcional)</span>@endunless</th>
                <td>
                    <x-ui.insignia :tipo="$entregable['completo'] ? 'exito' : 'advertencia'">{{ $entregable['completo'] ? 'Completo' : 'Pendiente' }}</x-ui.insignia>
                </td>
                <td>{{ $entregable['motivo'] ?? '—' }}</td>
                <td><x-ui.enlace :href="$entregable['url']">Abrir<span class="sr-only"> {{ $entregable['nombre'] }}</span></x-ui.enlace></td>
            </tr>
        @endforeach
    </x-ui.tabla>
@endsection
