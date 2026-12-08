{{-- Redacción del acta de constitución (spec 004, historia 1; contracts/rutas-http.md → inicio.acta.create). --}}
@extends('layouts.app')

@section('titulo', 'Redactar el acta · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Redactar el acta de constitución" id="titulo-formulario"
        :descripcion="'Se guardará como borrador. Después, registra la aprobación del sponsor de '.$proyecto->nombre.'.'"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Acta de constitución', route('inicio.acta.show', $proyecto)], ['Redactar']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('inicio.acta.store', $proyecto)" titulo="titulo-formulario">
            @include('inicio.acta._campos', ['acta' => null])
            <x-formulario.acciones>
                <x-formulario.boton>Guardar el acta como borrador</x-formulario.boton>
                <x-ui.enlace :href="route('inicio.acta.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
