{{-- Panel del Superadmin (spec 002, historia 6; FR-031). La 003 y siguientes añaden el portafolio. --}}
@extends('layouts.app')

@section('titulo', 'Panel de la PMO')

@section('contenido')
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Panel de la PMO</h1>

    <section aria-labelledby="titulo-accesos" class="mb-8">
        <h2 id="titulo-accesos" class="mb-3 text-xl font-semibold text-slate-900">Accesos</h2>
        <ul class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                [route('usuarios.index'), 'Usuarios', 'Crea cuentas, asigna roles y desactiva accesos.'],
                [route('auditoria.index'), 'Bitácora', 'Consulta quién hizo qué y cuándo.'],
                [route('estado'), 'Estado del sistema', 'Versión, entorno y conexión con la base de datos.'],
            ] as [$enlace, $titulo, $descripcion])
                <li class="rounded-md border border-slate-300 bg-white p-4">
                    <a href="{{ $enlace }}" class="font-semibold text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">{{ $titulo }}</a>
                    <p class="mt-1 text-sm text-slate-700">{{ $descripcion }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="titulo-usuarios">
        <h2 id="titulo-usuarios" class="mb-3 text-xl font-semibold text-slate-900">Usuarios activos por rol</h2>
        <dl class="grid max-w-md grid-cols-2 gap-4">
            @foreach ($roles as $rol)
                <div class="rounded-md border border-slate-300 bg-white p-4">
                    <dt class="text-sm text-slate-700">{{ $rol->etiqueta() }}</dt>
                    <dd class="text-3xl font-bold text-slate-900">{{ $activosPorRol[$rol->value] ?? 0 }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endsection
