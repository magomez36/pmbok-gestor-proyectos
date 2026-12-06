{{-- Confirmación de la desactivación (spec 002, FR-017): explica los efectos y enfoca la acción segura. --}}
@extends('layouts.app')

@section('titulo', 'Desactivar usuario')

@section('contenido')
    <div class="max-w-xl">
        <h1 class="mb-4 text-2xl font-bold text-slate-900">¿Desactivar a {{ $usuario->name }}?</h1>
        <ul class="mb-6 list-disc space-y-1 ps-5 text-slate-800">
            <li>{{ $usuario->name }} ({{ $usuario->email }}) no podrá iniciar sesión, y si ahora tiene una sesión abierta, saldrá del sistema en su siguiente acción.</li>
            <li>Su historial y los registros de la bitácora se conservan.</li>
            <li>Podrás reactivar la cuenta cuando quieras.</li>
        </ul>

        <form method="POST" action="{{ route('usuarios.desactivar', $usuario) }}" class="flex flex-wrap items-center gap-4">
            @csrf
            <a href="{{ route('usuarios.edit', $usuario) }}" autofocus class="inline-flex min-h-11 items-center rounded-md border border-slate-500 bg-white px-4 py-2 font-semibold text-slate-900 hover:bg-slate-100 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Cancelar</a>
            <x-formulario.boton variante="peligro">Sí, desactivar la cuenta</x-formulario.boton>
        </form>
    </div>
@endsection
