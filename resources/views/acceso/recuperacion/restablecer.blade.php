{{-- Nueva contraseña desde el enlace del correo (spec 002, historia 4; FR-009). --}}
@extends('layouts.app')

@section('titulo', 'Elegir una contraseña nueva')

@section('contenido')
    <div class="mx-auto max-w-md">
        <h1 id="titulo-formulario" class="mb-6 text-2xl font-bold text-slate-900">Elegir una contraseña nueva</h1>

        <x-formulario.resumen-errores />

        @error('email')
            @if ($message === __('passwords.token'))
                <p class="mb-6"><a href="{{ route('password.request') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Pedir un enlace nuevo</a></p>
            @endif
        @enderror

        <form method="POST" action="{{ route('password.store') }}" aria-labelledby="titulo-formulario">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-formulario.campo name="email" type="email" label="Correo electrónico" :value="$email" autocomplete="username" requerido />
            <x-formulario.campo name="password" type="password" label="Contraseña nueva" autocomplete="new-password" minlength="8"
                ayuda="Al menos 8 caracteres y distinta de tu correo. Una frase larga es más segura y fácil de recordar." requerido />
            <x-formulario.campo name="password_confirmation" type="password" label="Repite la contraseña nueva" autocomplete="new-password" minlength="8" requerido />
            <x-formulario.boton>Guardar la contraseña y entrar</x-formulario.boton>
        </form>
    </div>
@endsection
