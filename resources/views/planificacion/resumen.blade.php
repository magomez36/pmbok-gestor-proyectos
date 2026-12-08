{{-- Resumen de la planificación: entregables de la fase, aprobación y accesos (spec 006, FR-031; contracts/rutas-http.md → resumen). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Planificación',
    'descripcion' => 'Enfoque, alcance, cronograma, presupuesto, equipo, riesgos, comunicaciones y criterios. Al aprobarla se congelan las líneas base de alcance, cronograma y costo.',
    'actual' => 'resumen',
])

@section('acciones')
    @if ($editable && $proyecto->fase === App\Models\Enums\Fase::Planificacion)
        <x-formulario.boton :href="route('planificacion.aprobacion.create', $proyecto)">Revisar y aprobar la planificación</x-formulario.boton>
    @endif
@endsection

@section('planificacion')
    @if ($resumen['aprobadaEn'] !== null)
        <x-ui.alerta tipo="exito" titulo="Líneas base aprobadas">
            La planificación se aprobó el <x-ui.fecha :valor="$resumen['aprobadaEn']" />. Desde entonces el alcance, el cronograma y el costo solo cambian con una solicitud de cambio aprobada.
        </x-ui.alerta>
    @endif

    <x-ui.tabla id="entregables" :titulo="$resumen['completos'].' de '.$resumen['total'].' entregables de la Planificación completos.'">
        <x-slot:cabecera>
            <th scope="col">Entregable</th>
            <th scope="col">Estado</th>
            <th scope="col">Qué falta</th>
            <th scope="col"><span class="sr-only">Pantalla</span></th>
        </x-slot:cabecera>

        @foreach ($resumen['entregables'] as $entregable)
            <tr>
                <th scope="row">{{ $entregable['nombre'] }}@unless ($entregable['obligatorio']) <span class="font-normal text-texto-secundario">(opcional)</span>@endunless</th>
                <td>
                    <x-ui.insignia :tipo="$entregable['completo'] ? 'exito' : 'advertencia'">{{ $entregable['completo'] ? 'Completo' : 'Pendiente' }}</x-ui.insignia>
                </td>
                <td>{{ $entregable['motivo'] ?? '—' }}</td>
                <td>
                    @if ($entregable['url'] !== null)
                        <x-ui.enlace :href="$entregable['url']">Abrir<span class="sr-only"> {{ $entregable['nombre'] }}</span></x-ui.enlace>
                    @else
                        —
                    @endif
                </td>
            </tr>
        @endforeach
    </x-ui.tabla>
@endsection
