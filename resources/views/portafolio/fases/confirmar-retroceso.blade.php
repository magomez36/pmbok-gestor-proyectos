{{-- Confirmación del retroceso de fase (spec 003, FR-018; research D-02, D-28). --}}
@extends('layouts.app')

@php($anterior = $proyecto->fase->anterior())

@section('titulo', 'Volver a '.$anterior->etiqueta().' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.migas :items="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Volver a '.$anterior->etiqueta()]]" />

    <x-ui.confirmacion
        :titulo="'¿Volver a '.$anterior->etiqueta().'?'"
        :action="route('proyectos.fase.retroceder', [$proyecto, ...$datos])"
        :cancelar="route('proyectos.show', $proyecto)"
        :confirmar="'Sí, volver a '.$anterior->etiqueta()"
        id="retroceder">
        <ul>
            <li>{{ $proyecto->nombre }} volverá de {{ $proyecto->fase->etiqueta() }} a {{ $anterior->etiqueta() }}, y para avanzar de nuevo hará falta registrar otra aprobación.</li>
            <li>Los entregables completos no se reabren.</li>
            <li>Quedará en el historial de fases y en la bitácora con este motivo: «{{ $datos['motivo'] }}».</li>
        </ul>
    </x-ui.confirmacion>
@endsection
