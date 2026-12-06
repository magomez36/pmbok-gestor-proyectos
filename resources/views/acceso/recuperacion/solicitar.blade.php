{{-- Petición del enlace de recuperación (spec 002, historia 4; contracts/rutas-http.md). --}}
@extends('layouts.app')

@section('titulo', 'Recuperar la contraseña')

@section('contenido')
    <div class="mx-auto max-w-md">
        <h1 id="titulo-formulario" class="mb-2 text-2xl font-bold text-slate-900">Recuperar la contraseña</h1>
        <p class="mb-6 text-slate-700">Escribe el correo de tu cuenta y te enviaremos un enlace para elegir una contraseña nueva.</p>

        <x-formulario.resumen-errores />

        <form method="POST" action="{{ route('password.email') }}" aria-labelledby="titulo-formulario">
            @csrf
            <x-formulario.campo name="email" type="email" label="Correo electrónico" autocomplete="username" enterkeyhint="send" requerido />
            <div class="flex flex-wrap items-center gap-4">
                <x-formulario.boton>Enviar el enlace</x-formulario.boton>
                <a href="{{ route('login') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Volver a iniciar sesión</a>
            </div>
        </form>
    </div>
@endsection
