{{--
    Retroceso a la fase anterior, primer paso: el motivo (spec 003, FR-018; contracts/rutas-http.md → "Paso de fase").
    El formulario se revisa (GET con revisar=1) y se confirma con x-ui.confirmacion (research D-28).
--}}
@extends('layouts.app')

@php($anterior = $proyecto->fase->anterior())

@section('titulo', 'Volver a '.$anterior->etiqueta().' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="'Volver a '.$anterior->etiqueta()" id="titulo-formulario"
        :descripcion="$proyecto->nombre.' volverá de '.$proyecto->fase->etiqueta().' a '.$anterior->etiqueta().'. Explica por qué; antes de hacerlo te pediremos que lo confirmes.'"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Volver a '.$anterior->etiqueta()]]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario metodo="GET" :action="route('proyectos.fase.retroceder.confirmar', $proyecto)" titulo="titulo-formulario">
            <input type="hidden" name="fase" value="{{ $proyecto->fase->value }}">
            <input type="hidden" name="revisar" value="1">
            <x-formulario.area-texto name="motivo" label="Motivo" maxlength="1000" filas="4"
                ayuda="Por qué hay que volver a la fase anterior; quedará en el historial y en la bitácora. Hasta 1000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>Revisar el retroceso</x-formulario.boton>
                <x-ui.enlace :href="route('proyectos.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
