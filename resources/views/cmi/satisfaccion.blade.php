{{-- Registro de la satisfacción del sponsor (spec 010, FR-004). Solo el gerente del proyecto. --}}
@extends('layouts.app')

@include('cmi.partes.menu')

@section('titulo', 'Satisfacción del sponsor de '.$proyecto->descripcionCorta())

@section('contenido')
    <x-ui.encabezado-pagina titulo="Satisfacción del sponsor" id="titulo-formulario"
        :descripcion="'Proyecto '.$proyecto->descripcionCorta().'. El cuadro de mando usa la más reciente.'"
        :migas="[['Cuadro de mando', route('cmi.index')], [$proyecto->descripcionCorta(), route('cmi.proyecto', $proyecto)], ['Satisfacción del sponsor']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('cmi.satisfaccion.store', $proyecto)" titulo="titulo-formulario">
            <x-formulario.opciones name="valor" legend="Puntuación" requerido :opciones="[
                '5' => ['5', 'Muy satisfecho.'],
                '4' => ['4', 'Satisfecho.'],
                '3' => ['3', 'Ni satisfecho ni insatisfecho.'],
                '2' => ['2', 'Insatisfecho.'],
                '1' => ['1', 'Muy insatisfecho.'],
            ]" />
            <x-formulario.fecha name="fecha" label="Fecha" :value="$hoy" :max="$hoy" ayuda="El día en que el sponsor dio su opinión. Si ya hay una de ese día, se sustituye." requerido />
            <x-formulario.area-texto name="nota" label="Nota" maxlength="500" filas="3" ayuda="Opcional: cómo se obtuvo o qué comentó. Hasta 500 caracteres." />
            <x-formulario.acciones>
                <x-formulario.boton>Registrar la satisfacción</x-formulario.boton>
                <x-ui.enlace :href="route('cmi.proyecto', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
