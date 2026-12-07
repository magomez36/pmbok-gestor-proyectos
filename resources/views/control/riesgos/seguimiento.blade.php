{{-- Seguimiento de un riesgo: contexto, formulario e historial (spec 008, FR-012). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Seguimiento de '.$riesgo->codigo,
    'descripcion' => $riesgo->descripcion,
    'migas' => [['Riesgos', route('control.riesgos.index', $proyecto)]],
])

@use('App\Models\Enums\EstadoRiesgo')

@section('control')
    <x-ui.tarjeta titulo="Respuesta prevista" id="titulo-respuesta">
        <x-ui.datos>
            <dt>Severidad</dt>
            <dd>{{ $riesgo->severidad }} (probabilidad {{ $riesgo->probabilidad }} × impacto {{ $riesgo->impacto }})</dd>
            <dt>Responsable</dt>
            <dd>{{ $riesgo->responsable?->nombre ?? 'Sin responsable' }}</dd>
            <dt>Disparadores</dt>
            <dd>{{ implode(' · ', $riesgo->disparadores) ?: 'Sin disparadores' }}</dd>
            <dt>{{ $riesgo->estrategia->etiqueta() }}</dt>
            <dd class="whitespace-pre-line">{{ $riesgo->plan_respuesta }}</dd>
        </x-ui.datos>
    </x-ui.tarjeta>

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('control.riesgos.seguimiento.store', [$proyecto, $riesgo->id])" titulo="titulo-pagina">
            <x-formulario.opciones name="estado" legend="Estado del riesgo" :value="$riesgo->estado" requerido :opciones="[
                EstadoRiesgo::Identificado->value => ['Identificado', 'Sin señales de que vaya a ocurrir.'],
                EstadoRiesgo::EnSeguimiento->value => ['En seguimiento', 'Se vigila de cerca o ya se aplica la respuesta.'],
                EstadoRiesgo::Materializado->value => ['Materializado', 'Ya ocurrió: hay que aplicar el plan de respuesta.'],
                EstadoRiesgo::Cerrado->value => ['Cerrado', 'Ya no puede ocurrir o está resuelto.'],
            ]" />
            <x-formulario.area-texto name="nota" label="Nota" maxlength="1000" filas="4" ayuda="Qué ha cambiado desde la última revisión y qué se va a hacer. Hasta 1000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>Registrar el seguimiento</x-formulario.boton>
                <x-ui.enlace :href="route('control.riesgos.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($riesgo->seguimientos !== [])
        <x-ui.tabla id="seguimientos" titulo="Seguimientos anteriores, del más reciente al más antiguo">
            <x-slot:cabecera><th scope="col">Fecha</th><th scope="col">Estado</th><th scope="col">Nota</th><th scope="col">Registrado por</th></x-slot:cabecera>
            @foreach (array_reverse($riesgo->seguimientos) as $seguimiento)
                <tr>
                    <th scope="row"><x-ui.fecha :valor="App\Services\Control\DiaVisible::de($seguimiento['fecha'])" formato="fecha" /></th>
                    <td>{{ EstadoRiesgo::from($seguimiento['estado'])->etiqueta() }}</td>
                    <td>{{ $seguimiento['nota'] }}</td>
                    <td>{{ $seguimiento['registrado_por']['nombre'] }}</td>
                </tr>
            @endforeach
        </x-ui.tabla>
    @endif
@endsection
