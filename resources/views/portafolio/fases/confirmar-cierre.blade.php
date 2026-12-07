{{-- Confirmación del cierre de un proyecto (spec 003, FR-020; research D-28): es definitivo. --}}
@extends('layouts.app')

@section('titulo', 'Cerrar '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.migas :items="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Cerrar el proyecto']]" />

    <x-ui.confirmacion
        :titulo="'¿Cerrar el proyecto '.$proyecto->nombre.'?'"
        :action="route('proyectos.fase.avanzar', [$proyecto, ...$datos])"
        :cancelar="route('proyectos.show', $proyecto)"
        confirmar="Sí, cerrar el proyecto"
        id="cerrar">
        <ul>
            <li>El cierre es definitivo: el proyecto quedará cerrado y nadie podrá modificarlo ni cambiar su fase.</li>
            <li>
                Se registrará la aprobación de {{ $aprobacion->nombre }} ({{ $aprobacion->rol }}) del
                <x-ui.fecha :valor="$aprobacion->fecha" formato="fecha" />, con este comentario: «{{ $aprobacion->comentario }}».
            </li>
            <li>El cierre quedará en el historial de fases y en la bitácora.</li>
        </ul>
    </x-ui.confirmacion>
@endsection
