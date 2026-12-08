{{--
    Aprobación de la planificación (spec 006, historia 9; FR-025; research D-05): si todas las comprobaciones se cumplen,
    la confirmación (x-ui.confirmacion en modo página: su <h1> es el de la pantalla y el foco empieza en Cancelar) con
    sus consecuencias; debajo, las comprobaciones con su estado y el motivo de las que fallan.
--}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Aprobar la planificación',
    'descripcion' => 'Al aprobarla se guarda una copia fija del alcance, el cronograma y el costo: las líneas base con las que se medirá el desempeño.',
    'sinEncabezado' => $puede,
])

@section('planificacion')
    @if ($puede)
        <x-ui.confirmacion titulo="¿Aprobar la planificación y congelar las líneas base?" :action="route('planificacion.aprobacion.store', $proyecto)"
            :cancelar="route('planificacion.resumen', $proyecto)" confirmar="Sí, aprobar y congelar las líneas base" id="aprobar">
            <ul>
                <li>Se guarda la versión 1 de las líneas base de alcance, cronograma y costo.</li>
                <li>El enfoque, el alcance, el cronograma, el presupuesto y los criterios dejan de poder editarse: cualquier cambio será una solicitud de cambio (Seguimiento y control).</li>
                <li>El equipo, la matriz RACI, los riesgos y las comunicaciones se pueden seguir actualizando.</li>
                <li>La aprobación no se puede retirar.</li>
            </ul>
        </x-ui.confirmacion>
    @else
        <x-ui.alerta tipo="advertencia" titulo="Todavía no se puede aprobar">Corrige lo que falta para poder aprobar la planificación.</x-ui.alerta>
    @endif

    <x-ui.tabla id="comprobaciones" :titulo="collect($comprobaciones)->where('cumple', true)->count().' de '.count($comprobaciones).' comprobaciones correctas'">
        <x-slot:cabecera>
            <th scope="col">Comprobación</th>
            <th scope="col">Estado</th>
            <th scope="col">Qué falta</th>
        </x-slot:cabecera>
        @foreach ($comprobaciones as $comprobacion)
            <tr>
                <th scope="row">{{ $comprobacion['texto'] }}</th>
                <td><x-ui.insignia :tipo="$comprobacion['cumple'] ? 'exito' : 'error'">{{ $comprobacion['cumple'] ? 'Cumple' : 'Falta' }}</x-ui.insignia></td>
                <td>{{ $comprobacion['motivo'] ?? '—' }}</td>
            </tr>
        @endforeach
    </x-ui.tabla>

    @unless ($puede)
        <p><x-ui.enlace :href="route('planificacion.resumen', $proyecto)">Volver al resumen de la planificación</x-ui.enlace></p>
    @endunless
@endsection
