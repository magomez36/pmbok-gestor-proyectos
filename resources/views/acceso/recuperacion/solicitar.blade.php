{{-- Petición del enlace de recuperación (spec 002, historia 4; contracts/rutas-http.md). --}}
@extends('layouts.app')

@section('titulo', 'Recuperar la contraseña')

@section('contenido')
    <div class="mx-auto flex max-w-acceso flex-col gap-bloque">
        <x-ui.encabezado-pagina titulo="Recuperar la contraseña" id="titulo-formulario"
            descripcion="Escribe el correo de tu cuenta y te enviaremos un enlace para elegir una contraseña nueva." />

        <x-formulario.resumen-errores />

        <x-ui.tarjeta>
            <x-formulario.formulario :action="route('password.email')" titulo="titulo-formulario">
                <x-formulario.campo name="email" type="email" label="Correo electrónico" autocomplete="username" enterkeyhint="send" requerido />
                <x-formulario.acciones>
                    <x-formulario.boton>Enviar el enlace</x-formulario.boton>
                    <x-ui.enlace :href="route('login')">Volver a iniciar sesión</x-ui.enlace>
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>
    </div>
@endsection
