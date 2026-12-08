{{-- Alta y edición de un riesgo (spec 006, historia 6; FR-020, FR-021; contracts/rutas-http.md → riesgos). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => $riesgo ? 'Editar el riesgo '.$riesgo->codigo : 'Registrar un riesgo',
    'descripcion' => 'La severidad se calcula sola: probabilidad × impacto. Alta de 15 a 25, media de 8 a 14 y baja de 1 a 7.',
    'migas' => [['Riesgos', route('planificacion.riesgos.index', $proyecto)]],
])

@php
    $escala = ['1' => ['1', 'Muy baja'], '2' => ['2', 'Baja'], '3' => ['3', 'Media'], '4' => ['4', 'Alta'], '5' => ['5', 'Muy alta']];
    $estrategias = [
        'evitar' => 'Evitar (amenaza)', 'mitigar' => 'Mitigar (amenaza)', 'transferir' => 'Transferir (amenaza)',
        'explotar' => 'Explotar (oportunidad)', 'mejorar' => 'Mejorar (oportunidad)', 'compartir' => 'Compartir (oportunidad)',
        'escalar' => 'Escalar (amenaza u oportunidad)', 'aceptar' => 'Aceptar (amenaza u oportunidad)',
    ];
@endphp

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$riesgo ? route('planificacion.riesgos.update', [$proyecto, $riesgo->id]) : route('planificacion.riesgos.store', $proyecto)"
            :metodo="$riesgo ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="1000" filas="3" requerido
                ayuda="Qué puede pasar y qué efecto tendría en el proyecto." :value="$riesgo?->descripcion" />
            <x-formulario.seleccion name="tipo" label="Tipo de riesgo" vacia="Elige un tipo" requerido :opciones="$tipos" :value="$riesgo?->tipo" />
            <x-formulario.opciones name="probabilidad" legend="Probabilidad" requerido :opciones="$escala" :value="$riesgo?->probabilidad" />
            <x-formulario.opciones name="impacto" legend="Impacto" requerido :opciones="$escala" :value="$riesgo?->impacto" />
            <x-formulario.seleccion name="estrategia" label="Estrategia de respuesta" vacia="Elige una estrategia" requerido :opciones="$estrategias" :value="$riesgo?->estrategia" />
            <x-formulario.area-texto name="plan_respuesta" label="Plan de respuesta" maxlength="2000" filas="3" requerido
                ayuda="Qué se hará, cuándo y con qué recursos." :value="$riesgo?->plan_respuesta" />
            <x-formulario.seleccion name="responsable_miembro_id" label="Responsable" vacia="Elige un miembro del equipo" requerido :opciones="$miembros" :value="$riesgo?->responsable_miembro_id" />
            <x-formulario.area-texto name="disparadores" label="Disparadores" filas="3" ayuda="Señales de que el riesgo se va a materializar. Uno por línea, hasta 10."
                :value="App\Services\Inicio\ListaDeLineas::aTexto($riesgo?->disparadores ?? [])" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $riesgo ? 'Guardar los cambios del riesgo' : 'Registrar el riesgo' }}</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.riesgos.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($riesgo)
        @include('planificacion.partes.eliminar', [
            'accion' => route('planificacion.riesgos.destroy', [$proyecto, $riesgo->id]),
            'titulo' => '¿Eliminar el riesgo '.$riesgo->codigo.'?',
            'confirmar' => 'Sí, eliminar el riesgo',
            'consecuencias' => 'Dejará de aparecer en el registro de riesgos. Sus datos quedan en la bitácora.',
            'impedimento' => $impedimentoEliminar,
            'id' => 'eliminar-riesgo',
        ])
    @endif
@endsection
