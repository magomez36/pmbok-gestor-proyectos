{{-- Confirmación antes de retirar la aprobación del acta (spec 004, FR-004; research D-02). --}}
@extends('layouts.app')

@section('titulo', 'Retirar la aprobación del acta · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.migas :items="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Acta de constitución', route('inicio.acta.show', $proyecto)], ['Retirar la aprobación']]" />

    <x-ui.confirmacion
        titulo="¿Retirar la aprobación del acta?"
        :action="route('inicio.acta.aprobacion.retirar', $proyecto)"
        :cancelar="route('inicio.acta.show', $proyecto)"
        confirmar="Sí, retirar la aprobación"
        id="retirar-aprobacion">
        <ul>
            <li>El acta volverá a borrador y podrás corregirla.</li>
            <li>Se perderá la aprobación de {{ $acta->aprobacion['aprobada_por'] ?? 'el sponsor' }}; quedará guardada en la bitácora.</li>
            <li>El entregable «Acta de constitución aprobada por el sponsor» volverá a estar pendiente: para pasar a Planificación hará falta una nueva aprobación.</li>
        </ul>
    </x-ui.confirmacion>
@endsection
