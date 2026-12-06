{{-- Edición de usuario, estado y reenvío del enlace (spec 002, historia 3; contracts/rutas-http.md → "Usuarios"). --}}
@extends('layouts.app')

@section('titulo', 'Editar usuario')

@section('contenido')
    <p class="mb-2"><a href="{{ route('usuarios.index') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">← Volver a usuarios</a></p>
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Editar a {{ $usuario->name }}</h1>

    <x-formulario.resumen-errores />

    <section aria-labelledby="titulo-datos" class="mb-10">
        <h2 id="titulo-datos" class="mb-4 text-xl font-semibold text-slate-900">Datos y rol</h2>
        <form method="POST" action="{{ route('usuarios.update', $usuario) }}" aria-labelledby="titulo-datos" class="max-w-xl">
            @csrf
            @method('PUT')
            @include('acceso.usuarios._campos', ['usuario' => $usuario])
            <x-formulario.boton>Guardar cambios</x-formulario.boton>
        </form>
    </section>

    <section aria-labelledby="titulo-estado" class="mb-10 max-w-xl">
        <h2 id="titulo-estado" class="mb-2 text-xl font-semibold text-slate-900">Estado de la cuenta</h2>
        <p class="mb-4 text-slate-800">
            La cuenta está <strong>{{ $usuario->activo ? 'activa' : 'desactivada' }}</strong>@if (! $usuario->activo && $usuario->desactivado_en) desde el {{ $usuario->desactivado_en->timezone(config('app.display_timezone'))->format('d/m/Y H:i') }}@endif.
        </p>
        @error('estado')
            <p id="campo-estado" class="mb-4 flex items-start gap-1 text-sm font-medium text-red-800"><span aria-hidden="true">▲</span><span><span class="sr-only">Error: </span>{{ $message }}</span></p>
        @enderror

        @if ($usuario->activo)
            @can('desactivar', $usuario)
                {{-- La confirmación es una página propia: funciona sin JavaScript y en cualquier navegador (research D-18). --}}
                <a href="{{ route('usuarios.desactivar.confirmar', $usuario) }}" class="inline-flex min-h-11 items-center rounded-md bg-red-800 px-4 py-2 font-semibold text-white hover:bg-red-900 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Desactivar cuenta…</a>
            @else
                <p class="text-sm text-slate-700">No puedes desactivar tu propia cuenta.</p>
            @endcan
        @else
            <form method="POST" action="{{ route('usuarios.reactivar', $usuario) }}">
                @csrf
                <x-formulario.boton variante="secundario">Reactivar cuenta</x-formulario.boton>
            </form>
        @endif
    </section>

    @if ($usuario->activo)
        <section aria-labelledby="titulo-enlace" class="max-w-xl">
            <h2 id="titulo-enlace" class="mb-2 text-xl font-semibold text-slate-900">Enlace para establecer la contraseña</h2>
            <p class="mb-4 text-slate-800">Envía un enlace nuevo si la persona no recibió el anterior o caducó. El anterior dejará de funcionar.</p>
            @error('enlace')
                <p id="campo-enlace" class="mb-4 flex items-start gap-1 text-sm font-medium text-red-800"><span aria-hidden="true">▲</span><span><span class="sr-only">Error: </span>{{ $message }}</span></p>
            @enderror
            <form method="POST" action="{{ route('usuarios.reenviar-enlace', $usuario) }}">
                @csrf
                <x-formulario.boton variante="secundario">Reenviar el enlace a {{ $usuario->email }}</x-formulario.boton>
            </form>
        </section>
    @endif
@endsection
