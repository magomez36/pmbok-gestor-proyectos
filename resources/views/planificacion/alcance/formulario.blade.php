{{-- Alta y edición de un elemento del alcance (spec 006, historia 2; FR-007, FR-008; contracts/rutas-http.md → alcance). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => $elemento ? 'Editar '.$elemento->codigo.' '.$elemento->nombre : 'Crear un elemento del alcance',
    'descripcion' => 'Los cambios quedan en la bitácora con su valor anterior y el nuevo.',
    'migas' => [['Alcance', route('planificacion.alcance.index', $proyecto)]],
])

@php
    $descripciones = [
        'entregable' => 'Producto o resultado verificable; puede tener elementos dentro.',
        'paquete_trabajo' => 'Último nivel de la EDT: el trabajo que se planifica y asigna.',
        'epica' => 'Agrupa historias de usuario relacionadas.',
        'historia' => 'Necesidad de una persona usuaria, con su estimación en puntos.',
    ];
    $opcionesTipo = collect($tipos)->mapWithKeys(fn ($tipo) => [$tipo->value => [$tipo->etiqueta(), $descripciones[$tipo->value]]])->all();
@endphp

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$elemento ? route('planificacion.alcance.update', [$proyecto, $elemento->id]) : route('planificacion.alcance.store', $proyecto)"
            :metodo="$elemento ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.opciones name="tipo" legend="Tipo" requerido :opciones="$opcionesTipo" :value="$elemento?->tipo" />
            <x-formulario.campo name="codigo" label="Código" maxlength="20" autocomplete="off" requerido
                ayuda="Único en el proyecto: 1.2.1 en una EDT, HU-07 en un backlog." :value="$elemento?->codigo" />
            <x-formulario.campo name="nombre" label="Nombre" maxlength="150" autocomplete="off" requerido :value="$elemento?->nombre" />
            <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="2000" filas="3" :value="$elemento?->descripcion" />
            <x-formulario.seleccion name="padre_id" label="Dentro de" vacia="Ninguno (primer nivel)" :opciones="$padres" :value="$padre"
                ayuda="Los paquetes de trabajo y las historias no admiten elementos dentro. Como máximo 4 niveles." />
            <x-formulario.campo name="orden" label="Orden" inputmode="numeric" requerido
                ayuda="Posición entre sus hermanos; en un backlog, la prioridad (1 es la más alta)." :value="$orden" />
            <x-formulario.campo name="estimacion_puntos" label="Estimación en puntos" inputmode="numeric"
                ayuda="Solo para historias de usuario, de 1 a 100." :value="$elemento?->estimacion_puntos" />
            <x-formulario.area-texto name="criterios_aceptacion" label="Criterios de aceptación" filas="4"
                ayuda="Uno por línea, hasta 20." :value="App\Services\Inicio\ListaDeLineas::aTexto($elemento?->criterios_aceptacion ?? [])" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $elemento ? 'Guardar los cambios del elemento' : 'Crear el elemento' }}</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.alcance.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($elemento)
        @include('planificacion.partes.eliminar', [
            'accion' => route('planificacion.alcance.destroy', [$proyecto, $elemento->id]),
            'titulo' => '¿Eliminar '.$elemento->codigo.' '.$elemento->nombre.'?',
            'confirmar' => 'Sí, eliminar el elemento',
            'consecuencias' => 'Dejará de aparecer en el alcance. Sus datos quedan en la bitácora.',
            'impedimento' => $impedimentoEliminar,
            'id' => 'eliminar-elemento',
        ])
    @endif
@endsection
