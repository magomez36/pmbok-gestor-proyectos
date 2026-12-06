{{-- Inicio de sesión (spec 002, historia 1; contracts/rutas-http.md → "Sesión"). --}}
@extends('layouts.app')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <div class="mx-auto max-w-md">
        <h1 id="titulo-formulario" class="mb-6 text-2xl font-bold text-slate-900">Iniciar sesión</h1>

        <x-formulario.resumen-errores />

        <form method="POST" action="{{ route('login.store') }}" aria-labelledby="titulo-formulario">
            @csrf
            <x-formulario.campo name="email" type="email" label="Correo electrónico" autocomplete="username" enterkeyhint="next" requerido />
            <x-formulario.campo name="password" type="password" label="Contraseña" autocomplete="current-password" enterkeyhint="done" requerido />

            <div class="flex flex-wrap items-center gap-4">
                <x-formulario.boton>Iniciar sesión</x-formulario.boton>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">¿Olvidaste tu contraseña?</a>
                @endif
            </div>
        </form>
    </div>
@endsection
