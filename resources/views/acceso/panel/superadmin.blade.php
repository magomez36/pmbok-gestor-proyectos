{{-- Panel del Superadmin (spec 002, historia 6; FR-031). La 003 y siguientes añaden el portafolio. --}}
@extends('layouts.app')

@section('titulo', 'Panel de la PMO')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Panel de la PMO" />

    <section aria-labelledby="titulo-accesos" class="flex flex-col gap-3">
        <h2 id="titulo-accesos" class="text-titulo-seccion font-semibold text-texto">Accesos</h2>
        <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,16rem),1fr))] gap-4">
            @foreach ([
                [route('usuarios.index'), 'Usuarios', 'Crea cuentas, asigna roles y desactiva accesos.'],
                [route('auditoria.index'), 'Bitácora', 'Consulta quién hizo qué y cuándo.'],
                [route('estado'), 'Estado del sistema', 'Versión, entorno y conexión con la base de datos.'],
            ] as [$enlace, $titulo, $descripcion])
                <li class="flex">
                    <x-ui.tarjeta class="flex-1">
                        <x-ui.enlace :href="$enlace" class="text-titulo-tarjeta font-semibold">{{ $titulo }}</x-ui.enlace>
                        <p class="text-pequeno text-texto-secundario">{{ $descripcion }}</p>
                    </x-ui.tarjeta>
                </li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="titulo-usuarios" class="flex flex-col gap-3">
        <h2 id="titulo-usuarios" class="text-titulo-seccion font-semibold text-texto">Usuarios activos por rol</h2>
        <x-ui.indicadores class="max-w-lectura">
            @foreach ($roles as $rol)
                <x-ui.indicador :etiqueta="$rol->etiqueta()" :valor="$activosPorRol[$rol->value] ?? 0" />
            @endforeach
        </x-ui.indicadores>
    </section>
@endsection
