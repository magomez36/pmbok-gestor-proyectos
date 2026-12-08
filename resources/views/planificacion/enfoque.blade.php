{{-- Enfoque de desarrollo (spec 006, historia 1; FR-004; contracts/rutas-http.md → enfoque). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Enfoque de desarrollo',
    'descripcion' => 'El enfoque decide cómo se desglosa el alcance: una EDT en el predictivo, un backlog en el ágil, o ambos en el híbrido.',
    'actual' => 'enfoque',
])

@php
    $opciones = [
        'predictivo' => ['Predictivo', 'Alcance y cronograma cerrados al planificar; el alcance se desglosa en una EDT con entregables y paquetes de trabajo.'],
        'agil' => ['Ágil', 'Entregas cortas y alcance que evoluciona; el alcance es un backlog priorizado de épicas e historias de usuario.'],
        'hibrido' => ['Híbrido', 'Combina ambos según el entregable; admite los cuatro tipos de elementos del alcance.'],
    ];
@endphp

@section('planificacion')
    @if ($noEncajan->isNotEmpty())
        <x-ui.alerta tipo="advertencia" titulo="Elementos del alcance que no encajan con el enfoque">
            {{ $noEncajan->count() === 1 ? 'Este elemento tiene' : 'Estos elementos tienen' }} un tipo que el enfoque {{ mb_strtolower($plan->enfoque->etiqueta()) }} no admite:
            {{ $noEncajan->map(fn ($e) => $e->codigo.' '.$e->nombre.' ('.$e->tipo->etiqueta().')')->implode(', ') }}.
            Corrígelos en el <x-ui.enlace :href="route('planificacion.alcance.index', $proyecto)">alcance</x-ui.enlace> antes de aprobar la planificación.
        </x-ui.alerta>
    @endif

    @if ($editable)
        <x-ui.tarjeta class="max-w-formulario">
            <x-formulario.formulario :action="route('planificacion.enfoque.update', $proyecto)" metodo="PUT" titulo="titulo-pagina">
                <x-formulario.opciones name="enfoque" legend="Enfoque de desarrollo" requerido :opciones="$opciones" :value="$plan?->enfoque" />
                <x-formulario.area-texto name="justificacion_enfoque" label="Justificación del enfoque" maxlength="2000" filas="4" requerido
                    ayuda="Por qué este enfoque encaja con el proyecto: estabilidad de los requisitos, participación del cliente, riesgo…" :value="$plan?->justificacion_enfoque" />
                <x-formulario.acciones>
                    <x-formulario.boton>Guardar el enfoque</x-formulario.boton>
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>
    @elseif ($plan === null)
        <x-ui.estado-vacio titulo="Todavía no se ha elegido el enfoque de desarrollo.">
            El gerente del proyecto lo elige en la fase de Planificación.
        </x-ui.estado-vacio>
    @else
        <x-ui.tarjeta class="max-w-lectura">
            <x-ui.datos>
                <dt>Enfoque</dt>
                <dd>{{ $plan->enfoque->etiqueta() }}</dd>
                <dt>Justificación</dt>
                <dd class="whitespace-pre-line">{{ $plan->justificacion_enfoque }}</dd>
            </x-ui.datos>
        </x-ui.tarjeta>
    @endif
@endsection
