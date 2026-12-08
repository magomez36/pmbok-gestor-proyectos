{{-- Edición del acta en borrador (spec 004, historia 1; contracts/rutas-http.md → inicio.acta.edit). --}}
@extends('layouts.app')

@section('titulo', 'Editar el acta · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Editar el acta de constitución" id="titulo-formulario"
        descripcion="El acta está en borrador: los cambios quedan en la bitácora con su valor anterior y el nuevo."
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Acta de constitución', route('inicio.acta.show', $proyecto)], ['Editar']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('inicio.acta.update', $proyecto)" metodo="PUT" titulo="titulo-formulario">
            @include('inicio.acta._campos', ['acta' => $acta])
            <x-formulario.acciones>
                <x-formulario.boton>Guardar los cambios del acta</x-formulario.boton>
                <x-ui.enlace :href="route('inicio.acta.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
