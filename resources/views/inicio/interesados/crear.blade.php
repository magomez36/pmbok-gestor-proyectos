{{-- Alta de un interesado (spec 004, historia 3; contracts/rutas-http.md → inicio.interesados.create). --}}
@extends('layouts.app')

@section('titulo', 'Registrar interesado · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Registrar interesado" id="titulo-formulario"
        :descripcion="'Añade una persona o un grupo al registro de interesados de '.$proyecto->nombre.'.'"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Interesados', route('inicio.interesados.index', $proyecto)], ['Registrar']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('inicio.interesados.store', $proyecto)" titulo="titulo-formulario">
            @include('inicio.interesados._campos', ['interesado' => null])
            <x-formulario.acciones>
                <x-formulario.boton>Registrar el interesado</x-formulario.boton>
                <x-ui.enlace :href="route('inicio.interesados.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
