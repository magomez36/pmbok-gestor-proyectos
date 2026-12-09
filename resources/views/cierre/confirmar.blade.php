{{-- Confirmación del cierre del proyecto (spec 009, FR-011): es definitivo. Como la de la 003, el único <h1> es el de x-ui.confirmacion. --}}
@extends('layouts.app')

@section('titulo', 'Cerrar '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.migas :items="[
        ['Portafolio', route('proyectos.index')],
        [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)],
        ['Cierre', route('cierre.resumen', $proyecto)],
        ['Aprobación del cierre', route('cierre.aprobacion.show', $proyecto)],
        ['Cerrar el proyecto'],
    ]" />

    <x-ui.confirmacion
        :titulo="'¿Cerrar el proyecto '.$proyecto->nombre.'?'"
        :action="route('cierre.aprobacion.store', [$proyecto, ...$datos])"
        :cancelar="route('cierre.aprobacion.show', $proyecto)"
        confirmar="Sí, cerrar el proyecto"
        id="cerrar">
        <ul>
            <li>El cierre es definitivo: el proyecto quedará archivado en solo lectura y nadie podrá modificarlo.</li>
            <li>
                Se registrará la aprobación de {{ $aprobacion->nombre }} ({{ $aprobacion->rol }}) del
                <x-ui.fecha :valor="$aprobacion->fecha" formato="fecha" />, con este comentario: «{{ $aprobacion->comentario }}».
            </li>
            <li>Sus lecciones aprendidas consolidadas pasarán a la biblioteca del portafolio.</li>
        </ul>
    </x-ui.confirmacion>
@endsection
