{{-- Riesgos del proyecto con su último seguimiento (spec 008, historia 4; FR-013). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Seguimiento de riesgos',
    'descripcion' => 'Revisa cada riesgo abierto al menos una vez cada '.App\Services\Control\EntregablesControl::DIAS_SEGUIMIENTO.' días.',
    'actual' => 'riesgos',
])

@use('App\Models\Enums\EstadoRiesgo')

@section('control')
    <x-ui.tabla id="riesgos" :vacia="$riesgos->isEmpty()" :titulo="$riesgos->count().($riesgos->count() === 1 ? ' riesgo' : ' riesgos').': primero los abiertos de mayor severidad'">
        <x-slot:cabecera>
            <th scope="col">Riesgo</th>
            <th scope="col">Severidad</th>
            <th scope="col">Estado</th>
            <th scope="col">Disparadores</th>
            <th scope="col">Último seguimiento</th>
            @if ($gestiona)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>
        @foreach ($riesgos as $riesgo)
            @php($ultimo = collect($riesgo->seguimientos)->last())
            <tr>
                <th scope="row">{{ $riesgo->codigo }} · {{ $riesgo->descripcion }}</th>
                <td>
                    @if (App\Services\Control\RiesgosService::esAlto($riesgo))
                        <x-ui.insignia tipo="error">Alto: {{ $riesgo->severidad }}</x-ui.insignia>
                    @else
                        {{ $riesgo->severidad }}
                    @endif
                </td>
                <td><x-ui.insignia :tipo="match ($riesgo->estado) { EstadoRiesgo::Materializado => 'error', EstadoRiesgo::EnSeguimiento => 'informacion', default => 'neutro' }">{{ $riesgo->estado->etiqueta() }}</x-ui.insignia></td>
                <td>{{ implode(' · ', $riesgo->disparadores) ?: 'Sin disparadores' }}</td>
                <td>
                    @if ($ultimo)
                        <x-ui.fecha :valor="App\Services\Control\DiaVisible::de($ultimo['fecha'])" formato="fecha" /> · {{ $ultimo['nota'] }}
                    @else
                        Ninguno
                    @endif
                    @unless (App\Services\Control\EntregablesControl::alDia($riesgo))
                        <span class="block"><x-ui.insignia tipo="advertencia">Pendiente de revisar</x-ui.insignia></span>
                    @endunless
                </td>
                @if ($gestiona)
                    <td><x-ui.enlace :href="route('control.riesgos.seguimiento.create', [$proyecto, $riesgo->id])">Registrar seguimiento<span class="sr-only"> de {{ $riesgo->codigo }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach
        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay riesgos registrados.">Se registran en la Planificación, con su probabilidad, su impacto y la respuesta prevista.</x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
