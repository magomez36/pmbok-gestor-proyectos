{{--
    Horas y costos reales (spec 007, historia 3; FR-011 a FR-014). El costo real total es el AC del valor ganado de la
    spec 008; se compara con el BAC de la línea base de costo vigente.
--}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Horas y costos reales',
    'descripcion' => 'Las horas del equipo en cada tarea, con su costo fijado con la tarifa del miembro al registrarlas, y los demás costos reales del proyecto.',
    'actual' => 'trabajo',
])

@php
    use App\Services\Ejecucion\Horas;
    use App\Services\Planificacion\EntregablesPlanificacion as E;
    use App\Support\Dinero;
@endphp

@section('acciones')
    @if ($editable)
        <x-formulario.boton :href="route('ejecucion.horas.create', $proyecto)">Registrar horas</x-formulario.boton>
        <x-formulario.boton variante="secundario" :href="route('ejecucion.costos.create', $proyecto)">Registrar un costo</x-formulario.boton>
    @endif
@endsection

@section('ejecucion')
    <x-ui.indicadores>
        <x-ui.indicador etiqueta="Horas registradas" :valor="Horas::aTexto($totales['horas']).' h'" />
        <x-ui.indicador etiqueta="Costo de las horas" :valor="Dinero::formatear($totales['costoHoras'])" />
        <x-ui.indicador etiqueta="Otros costos reales" :valor="Dinero::formatear($totales['otrosCostos'])" />
        <x-ui.indicador etiqueta="Costo real total (AC)" :valor="Dinero::formatear($totales['costoReal'])">
            @if ($totales['bac'] !== null && $totales['bac'] > 0)
                {{ number_format($totales['costoReal'] * 100 / $totales['bac'], 1, ',', '.') }} % del presupuesto (BAC) de {{ Dinero::formatear($totales['bac']) }}
            @else
                Sin línea base de costo aprobada.
            @endif
        </x-ui.indicador>
    </x-ui.indicadores>

    <x-ui.tabla id="horas" :titulo="E::plural($registros->count(), 'registro de horas', 'registros de horas').', los más recientes primero'" :vacia="$registros->isEmpty()">
        <x-slot:cabecera>
            <th scope="col">Fecha</th>
            <th scope="col">Miembro</th>
            <th scope="col">Tarea</th>
            <th scope="col">Horas</th>
            <th scope="col">Costo</th>
            <th scope="col">Descripción</th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($registros as $registro)
            <tr>
                <th scope="row">@include('ejecucion.partes.dia', ['dia' => $registro->fecha])</th>
                <td>{{ $miembros[$registro->miembro_id] ?? '—' }}</td>
                <td>{{ $tareas[$registro->tarea_id] ?? '—' }}</td>
                <td>{{ Horas::aTexto($registro->horas) }} h</td>
                <td>{{ Dinero::formatear($registro->costo_centavos) }}</td>
                <td>{{ $registro->descripcion ?? '—' }}</td>
                @if ($editable)
                    <td><x-ui.enlace :href="route('ejecucion.horas.edit', [$proyecto, $registro->id])">Editar<span class="sr-only"> las horas de {{ $miembros[$registro->miembro_id] ?? 'un miembro' }} del {{ App\Support\Fechas::formatear(App\Services\Inicio\FechasInicio::diaVisible($registro->fecha), 'fecha') }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay horas registradas.">
                Registra las horas que dedica cada miembro del equipo a sus tareas. Su costo se calcula con la tarifa por hora del miembro.
                @if ($editable)
                    <x-slot:acciones>
                        <x-formulario.boton :href="route('ejecucion.horas.create', $proyecto)">Registrar las primeras horas</x-formulario.boton>
                    </x-slot:acciones>
                @endif
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>

    <x-ui.tabla id="costos" :titulo="E::plural($costos->count(), 'costo real', 'costos reales').' además de las horas, los más recientes primero'" :vacia="$costos->isEmpty()">
        <x-slot:cabecera>
            <th scope="col">Fecha</th>
            <th scope="col">Concepto</th>
            <th scope="col">Tipo</th>
            <th scope="col">Importe</th>
            <th scope="col">Tarea</th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($costos as $costo)
            <tr>
                <th scope="row">@include('ejecucion.partes.dia', ['dia' => $costo->fecha])</th>
                <td>{{ $costo->concepto }}</td>
                <td>{{ $tipos[$costo->tipo] ?? $costo->tipo }}</td>
                <td>{{ Dinero::formatear($costo->monto_centavos) }}</td>
                <td>{{ $tareas[$costo->tarea_id] ?? '—' }}</td>
                @if ($editable)
                    <td><x-ui.enlace :href="route('ejecucion.costos.edit', [$proyecto, $costo->id])">Editar<span class="sr-only"> {{ $costo->concepto }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay otros costos reales.">
                Licencias, servicios, materiales o viajes: todo lo que no son horas del equipo.
                @if ($editable)
                    <x-slot:acciones>
                        <x-formulario.boton variante="secundario" :href="route('ejecucion.costos.create', $proyecto)">Registrar un costo</x-formulario.boton>
                    </x-slot:acciones>
                @endif
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
