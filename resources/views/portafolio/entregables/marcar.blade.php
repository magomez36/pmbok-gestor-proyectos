{{-- Completar o reabrir a mano un entregable manual (spec 003, FR-015; research D-29). --}}
@extends('layouts.app')

@php($titulo = ($completar ? 'Completar ' : 'Reabrir ').$definicion->nombre)

@section('titulo', $titulo.' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$titulo" id="titulo-formulario" :descripcion="$definicion->descripcion"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], [$completar ? 'Completar entregable' : 'Reabrir entregable']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario titulo="titulo-formulario"
            :action="route($completar ? 'proyectos.entregables.completar' : 'proyectos.entregables.reabrir', [$proyecto, $definicion->clave])">
            <x-formulario.area-texto name="comentario" :label="$completar ? 'Comentario' : 'Motivo'" maxlength="1000" filas="4" requerido
                :ayuda="$completar
                    ? 'Cómo se cumplió, o dónde está la evidencia. Quedará en el proyecto y en la bitácora. Hasta 1000 caracteres.'
                    : 'Por qué vuelve a quedar pendiente. Quedará en el proyecto y en la bitácora. Hasta 1000 caracteres.'" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $completar ? 'Marcar como completo' : 'Reabrir el entregable' }}</x-formulario.boton>
                <x-ui.enlace :href="route('proyectos.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
