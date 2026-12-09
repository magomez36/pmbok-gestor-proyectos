{{-- Resumen del cierre: entregables de la fase con lo que falta y el cierre, si ya se hizo (spec 009, historia 6; FR-019). --}}
@extends('cierre.partes.pagina', [
    'titulo' => 'Cierre',
    'descripcion' => 'Aceptación formal de los entregables, informe final frente a las líneas base y lecciones aprendidas consolidadas. Con los tres completos, el sponsor aprueba el cierre.',
    'actual' => 'resumen',
])

@section('cierre')
    @if ($proyecto->estaCerrado())
        <x-ui.alerta tipo="exito" titulo="Proyecto cerrado">
            <p>Cerrado el <x-ui.fecha :valor="$proyecto->cerrado_en" />@if ($transicion && $transicion['aprobacion']), con la aprobación de {{ $transicion['aprobacion']['nombre'] }} ({{ $transicion['aprobacion']['rol'] }})@endif. Queda archivado en solo lectura.</p>
        </x-ui.alerta>
    @endif

    <x-ui.tabla id="entregables-fase" :titulo="$entregables['completos'].' de '.$entregables['total'].' entregables del Cierre completos.'">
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
                <td>{{ $entregable['aviso'] ?? $entregable['motivo'] ?? '—' }}</td>
                <td><x-ui.enlace :href="$entregable['url']">Abrir<span class="sr-only"> {{ $entregable['nombre'] }}</span></x-ui.enlace></td>
            </tr>
        @endforeach
    </x-ui.tabla>

    @unless ($proyecto->estaCerrado())
        <p><x-ui.enlace :href="route('cierre.aprobacion.show', $proyecto)">Ir a la aprobación del cierre</x-ui.enlace></p>
    @endunless
@endsection
