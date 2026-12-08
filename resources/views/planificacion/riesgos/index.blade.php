{{-- Registro de riesgos (spec 006, historia 6; FR-022; contracts/rutas-http.md → riesgos). El nivel va siempre en texto. --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Registro de riesgos',
    'descripcion' => 'Amenazas y oportunidades con su probabilidad, impacto, severidad (probabilidad × impacto), respuesta y responsable. Su seguimiento se hace en Seguimiento y control.',
    'actual' => 'riesgos',
])

@php
    use App\Services\Planificacion\NivelRiesgo;
    use App\Services\Planificacion\EntregablesPlanificacion as E;
@endphp

@section('acciones')
    @if ($editable && $riesgos->isNotEmpty())
        <x-formulario.boton :href="route('planificacion.riesgos.create', $proyecto)">Registrar un riesgo</x-formulario.boton>
    @endif
@endsection

@section('planificacion')
    @if ($riesgos->isNotEmpty())
        <x-ui.indicadores>
            <x-ui.indicador etiqueta="Severidad alta (15 a 25)" :valor="$niveles['alta']"><x-ui.insignia tipo="error">{{ E::plural($niveles['alta'], 'alta', 'altas') }}</x-ui.insignia></x-ui.indicador>
            <x-ui.indicador etiqueta="Severidad media (8 a 14)" :valor="$niveles['media']"><x-ui.insignia tipo="advertencia">{{ E::plural($niveles['media'], 'media', 'medias') }}</x-ui.insignia></x-ui.indicador>
            <x-ui.indicador etiqueta="Severidad baja (1 a 7)" :valor="$niveles['baja']"><x-ui.insignia>{{ E::plural($niveles['baja'], 'baja', 'bajas') }}</x-ui.insignia></x-ui.indicador>
        </x-ui.indicadores>
    @endif

    <x-ui.tabla id="riesgos" :vacia="$riesgos->isEmpty()" :titulo="E::plural($riesgos->count(), 'riesgo', 'riesgos').', de mayor a menor severidad'">
        <x-slot:cabecera>
            <th scope="col">Código</th>
            <th scope="col">Descripción</th>
            <th scope="col">Tipo</th>
            <th scope="col">Probabilidad</th>
            <th scope="col">Impacto</th>
            <th scope="col">Severidad</th>
            <th scope="col">Estrategia y respuesta</th>
            <th scope="col">Responsable</th>
            <th scope="col">Estado</th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($riesgos as $riesgo)
            @php($nivel = NivelRiesgo::deSeveridad($riesgo->severidad))
            <tr>
                <th scope="row">{{ $riesgo->codigo }}</th>
                <td>{{ $riesgo->descripcion }}</td>
                <td>{{ $tipos[$riesgo->tipo] ?? $riesgo->tipo }}</td>
                <td>{{ $riesgo->probabilidad }}</td>
                <td>{{ $riesgo->impacto }}</td>
                <td>{{ $riesgo->severidad }} <x-ui.insignia :tipo="$nivel->insignia()">{{ $nivel->etiqueta() }}</x-ui.insignia></td>
                <td><span class="font-medium">{{ $riesgo->estrategia->etiqueta() }}:</span> {{ $riesgo->plan_respuesta }}</td>
                <td>{{ $miembros[$riesgo->responsable_miembro_id] ?? '—' }}</td>
                <td>{{ $riesgo->estado->etiqueta() }}</td>
                @if ($editable)
                    <td><x-ui.enlace :href="route('planificacion.riesgos.edit', [$proyecto, $riesgo->id])">Editar<span class="sr-only"> {{ $riesgo->codigo }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay riesgos registrados.">
                Identifica las amenazas y las oportunidades del proyecto para planificar su respuesta. Cada riesgo necesita un responsable del equipo.
                @if ($editable)
                    <x-slot:acciones>
                        <x-formulario.boton :href="route('planificacion.riesgos.create', $proyecto)">Registrar el primer riesgo</x-formulario.boton>
                    </x-slot:acciones>
                @endif
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
