{{-- Edición de un interesado (spec 004, historia 3; contracts/rutas-http.md → inicio.interesados.edit). --}}
@extends('layouts.app')

@section('titulo', 'Editar '.$interesado->nombre.' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="'Editar a '.$interesado->nombre" id="titulo-formulario"
        descripcion="Los cambios quedan en la bitácora con su valor anterior y el nuevo. Si cambias el poder o el interés, puede cambiar de cuadrante."
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Interesados', route('inicio.interesados.index', $proyecto)], [$interesado->nombre, route('inicio.interesados.show', [$proyecto, $interesado->id])], ['Editar']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('inicio.interesados.update', [$proyecto, $interesado->id])" metodo="PUT" titulo="titulo-formulario">
            @include('inicio.interesados._campos', ['interesado' => $interesado])
            <x-formulario.acciones>
                <x-formulario.boton>Guardar los cambios del interesado</x-formulario.boton>
                <x-ui.enlace :href="route('inicio.interesados.show', [$proyecto, $interesado->id])">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
