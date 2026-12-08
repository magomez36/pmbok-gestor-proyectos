{{-- Confirmación antes de eliminar un interesado (spec 004, FR-010; contracts/rutas-http.md → inicio.interesados.confirmar-eliminacion). --}}
@extends('layouts.app')

@section('titulo', 'Eliminar '.$interesado->nombre.' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.migas :items="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Interesados', route('inicio.interesados.index', $proyecto)], [$interesado->nombre, route('inicio.interesados.show', [$proyecto, $interesado->id])], ['Eliminar']]" />

    <x-ui.confirmacion
        :titulo="'¿Eliminar a '.$interesado->nombre.' del registro de interesados?'"
        :action="route('inicio.interesados.destroy', [$proyecto, $interesado->id])"
        metodo="DELETE"
        :cancelar="route('inicio.interesados.show', [$proyecto, $interesado->id])"
        confirmar="Sí, eliminar el interesado"
        id="eliminar-interesado">
        <ul>
            <li>Desaparecerá del registro y de la matriz de poder e interés.</li>
            <li>Sus datos quedarán guardados en la bitácora.</li>
            <li>Si es el último interesado, el entregable «Registro de interesados» volverá a estar pendiente.</li>
        </ul>
    </x-ui.confirmacion>
@endsection
