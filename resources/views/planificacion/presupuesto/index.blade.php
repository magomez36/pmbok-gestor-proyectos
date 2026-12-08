{{-- Presupuesto por partidas (spec 006, historia 4; FR-017; contracts/rutas-http.md → presupuesto). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Presupuesto',
    'descripcion' => 'Partidas por categoría. El presupuesto hasta la conclusión (BAC) es la suma de las partidas sin la reserva de contingencia y será la línea base de costo.',
    'actual' => 'presupuesto',
])

@php
    use App\Support\Dinero;
    $diferencia = $resumen->diferenciaPreliminar();
@endphp

@section('acciones')
    @if ($editable && $resumen->partidas > 0)
        <x-formulario.boton :href="route('planificacion.presupuesto.create', $proyecto)">Registrar una partida</x-formulario.boton>
    @endif
@endsection

@section('planificacion')
    @if ($resumen->partidas === 0)
        <x-ui.estado-vacio titulo="Todavía no hay partidas en el presupuesto.">
            Estima el costo del proyecto por categorías: personal, equipos, software, servicios… y, si hace falta, una reserva de contingencia.
            @if ($editable)
                <x-slot:acciones>
                    <x-formulario.boton :href="route('planificacion.presupuesto.create', $proyecto)">Registrar la primera partida</x-formulario.boton>
                </x-slot:acciones>
            @endif
        </x-ui.estado-vacio>
    @else
        <x-ui.indicadores>
            <x-ui.indicador etiqueta="Presupuesto hasta la conclusión (BAC)" :valor="Dinero::formatear($resumen->bac)" />
            <x-ui.indicador etiqueta="Reserva de contingencia" :valor="Dinero::formatear($resumen->reserva)" />
            <x-ui.indicador etiqueta="Total con la reserva" :valor="Dinero::formatear($resumen->total())">
                @if ($diferencia !== null)
                    <p class="text-pequeno text-texto-secundario">
                        @if ($diferencia === 0)
                            Igual al presupuesto preliminar del acta.
                        @else
                            {{ Dinero::formatear(abs($diferencia)) }} {{ $diferencia > 0 ? 'por encima' : 'por debajo' }} del presupuesto preliminar del acta ({{ Dinero::formatear($resumen->preliminar) }}).
                        @endif
                    </p>
                @endif
            </x-ui.indicador>
        </x-ui.indicadores>

        @if ($resumen->coincideValorPlanificado())
            <x-ui.alerta tipo="exito">El valor planificado de las actividades coincide con el BAC.</x-ui.alerta>
        @else
            <x-ui.alerta tipo="advertencia" titulo="Valor planificado y presupuesto">
                {{ $resumen->avisoValorPlanificado() }} Ajusta el valor planificado en el <x-ui.enlace :href="route('planificacion.cronograma.index', $proyecto)">cronograma</x-ui.enlace> antes de aprobar la planificación.
            </x-ui.alerta>
        @endif

        @foreach ($resumen->categorias as $categoria)
            <x-ui.tabla :id="'partidas-'.$categoria['clave']"
                :titulo="$categoria['nombre'].': '.App\Services\Planificacion\EntregablesPlanificacion::plural($categoria['partidas']->count(), 'partida', 'partidas').', subtotal '.Dinero::formatear($categoria['subtotal'])">
                <x-slot:cabecera>
                    <th scope="col">Partida</th>
                    <th scope="col">Actividad</th>
                    <th scope="col">Reserva</th>
                    <th scope="col">Importe</th>
                    @if ($editable)
                        <th scope="col"><span class="sr-only">Acciones</span></th>
                    @endif
                </x-slot:cabecera>

                @foreach ($categoria['partidas'] as $partida)
                    <tr>
                        <th scope="row">{{ $partida->descripcion }}</th>
                        <td>{{ $actividades[$partida->actividad_id] ?? '—' }}</td>
                        <td>{{ $partida->es_reserva ? 'Sí' : 'No' }}</td>
                        <td>{{ Dinero::formatear($partida->monto_centavos) }}</td>
                        @if ($editable)
                            <td><x-ui.enlace :href="route('planificacion.presupuesto.edit', [$proyecto, $partida->id])">Editar<span class="sr-only"> {{ $partida->descripcion }}</span></x-ui.enlace></td>
                        @endif
                    </tr>
                @endforeach
            </x-ui.tabla>
        @endforeach
    @endif
@endsection
