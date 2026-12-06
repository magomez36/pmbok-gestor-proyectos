{{-- Alta de usuario (spec 002, historia 3; contracts/rutas-http.md → "Usuarios"). --}}
@extends('layouts.app')

@section('titulo', 'Nuevo usuario')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Nuevo usuario" id="titulo-formulario"
        descripcion="La persona recibirá un correo para establecer su contraseña. Tú no la conocerás."
        :migas="[['Usuarios', route('usuarios.index')], ['Nuevo usuario']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('usuarios.store')" titulo="titulo-formulario">
            @include('acceso.usuarios._campos', ['usuario' => null])
            <x-formulario.acciones>
                <x-formulario.boton>Crear usuario y enviar el correo</x-formulario.boton>
                <x-ui.enlace :href="route('usuarios.index')">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
