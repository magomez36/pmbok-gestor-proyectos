{{-- Inicio de sesión (spec 002, historia 1; contracts/rutas-http.md → "Sesión"). --}}
@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <div class="mx-auto flex max-w-acceso flex-col gap-bloque">
        <x-ui.encabezado-pagina titulo="Iniciar sesión" id="titulo-formulario" descripcion="Entra con el correo y la contraseña de tu cuenta." />

        <x-formulario.resumen-errores />

        <x-ui.tarjeta>
            <x-formulario.formulario :action="route('login.store')" titulo="titulo-formulario">
                <x-formulario.campo name="email" type="email" label="Correo electrónico" autocomplete="username" enterkeyhint="next" requerido />
                <x-formulario.campo name="password" type="password" label="Contraseña" autocomplete="current-password" enterkeyhint="done" requerido />

                <x-formulario.acciones>
                    <x-formulario.boton>Iniciar sesión</x-formulario.boton>
                    @if (Route::has('password.request'))
                        <x-ui.enlace :href="route('password.request')">¿Olvidaste tu contraseña?</x-ui.enlace>
                    @endif
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>
    </div>
@endsection
