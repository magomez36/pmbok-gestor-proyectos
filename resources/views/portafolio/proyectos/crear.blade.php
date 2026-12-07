{{-- Alta de proyecto (spec 003, historia 1; contracts/rutas-http.md → "Portafolio"). --}}
@extends('layouts.app')

@section('titulo', 'Nuevo proyecto')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Nuevo proyecto" id="titulo-formulario"
        descripcion="El proyecto empieza en la fase Inicio. Su gerente lo gestionará desde ahí."
        :migas="[['Portafolio', route('proyectos.index')], ['Nuevo proyecto']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('proyectos.store')" titulo="titulo-formulario">
            <x-formulario.campo name="codigo" label="Código" maxlength="20" autocomplete="off" autocorrect="off" autocapitalize="characters" spellcheck="false"
                ayuda="De 3 a 20 caracteres: letras sin tildes, números y guiones, por ejemplo PRY-006. No se puede cambiar después." requerido />
            @include('portafolio.proyectos._campos', ['proyecto' => null])
            <x-formulario.acciones>
                <x-formulario.boton>Crear el proyecto</x-formulario.boton>
                <x-ui.enlace :href="route('proyectos.index')">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
