{{-- Alta de usuario (spec 002, historia 3; contracts/rutas-http.md → "Usuarios"). --}}
@extends('layouts.app')

@section('titulo', 'Nuevo usuario')

@section('contenido')
    <p class="mb-2"><a href="{{ route('usuarios.index') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">← Volver a usuarios</a></p>
    <h1 id="titulo-formulario" class="mb-2 text-2xl font-bold text-slate-900">Nuevo usuario</h1>
    <p class="mb-6 text-slate-700">La persona recibirá un correo para establecer su contraseña. Tú no la conocerás.</p>

    <x-formulario.resumen-errores />

    <form method="POST" action="{{ route('usuarios.store') }}" aria-labelledby="titulo-formulario" class="max-w-xl">
        @csrf
        @include('acceso.usuarios._campos', ['usuario' => null])
        <x-formulario.boton>Crear usuario y enviar el correo</x-formulario.boton>
    </form>
@endsection
