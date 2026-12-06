{{-- Listado de usuarios con búsqueda y filtros (spec 002, historia 3; contracts/rutas-http.md → "Usuarios"). --}}
@extends('layouts.app')

@section('titulo', 'Usuarios')

@php($hayFiltros = collect($filtros)->filter(fn ($valor) => filled($valor))->isNotEmpty())

@section('contenido')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold text-slate-900">Usuarios</h1>
        <a href="{{ route('usuarios.create') }}" class="inline-flex min-h-11 items-center rounded-md bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Nuevo usuario</a>
    </div>

    <x-formulario.resumen-errores />

    <search class="mb-6 block">
        <form method="GET" action="{{ route('usuarios.index') }}" aria-label="Filtrar usuarios" class="flex flex-wrap items-end gap-4 rounded-md border border-slate-300 bg-white p-4">
            <div class="flex flex-col gap-1">
                <label for="campo-buscar" class="font-medium">Buscar por nombre o correo</label>
                <input id="campo-buscar" name="buscar" type="search" value="{{ $filtros['buscar'] ?? '' }}" maxlength="100" autocomplete="off" spellcheck="false"
                       class="min-h-11 rounded-md border border-slate-500 px-3 py-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
            </div>
            <div class="flex flex-col gap-1">
                <label for="campo-rol" class="font-medium">Rol</label>
                <select id="campo-rol" name="rol" class="min-h-11 rounded-md border border-slate-500 px-3 py-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <option value="">Todos</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->value }}" @selected(($filtros['rol'] ?? null) === $rol->value)>{{ $rol->etiqueta() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label for="campo-estado" class="font-medium">Estado</label>
                <select id="campo-estado" name="estado" class="min-h-11 rounded-md border border-slate-500 px-3 py-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <option value="">Todos</option>
                    <option value="activos" @selected(($filtros['estado'] ?? null) === 'activos')>Activos</option>
                    <option value="desactivados" @selected(($filtros['estado'] ?? null) === 'desactivados')>Desactivados</option>
                </select>
            </div>
            <x-formulario.boton variante="secundario">Filtrar</x-formulario.boton>
            @if ($hayFiltros)
                <a href="{{ route('usuarios.index') }}" class="inline-flex min-h-11 items-center font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Quitar filtros</a>
            @endif
        </form>
    </search>

    @if ($usuarios->isEmpty())
        <div class="rounded-md border border-slate-300 bg-white p-6">
            @if ($hayFiltros)
                <p class="mb-3">No hay usuarios que coincidan con los filtros.</p>
                <a href="{{ route('usuarios.index') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Quitar filtros</a>
            @else
                <p class="mb-3">Todavía no hay usuarios.</p>
                <a href="{{ route('usuarios.create') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Crear el primer usuario</a>
            @endif
        </div>
    @else
        <div class="overflow-x-auto rounded-md border border-slate-300 bg-white">
            <table class="w-full text-left text-sm">
                <caption class="px-4 py-3 text-left text-slate-700">{{ $usuarios->total() }} {{ $usuarios->total() === 1 ? 'usuario' : 'usuarios' }}{{ $hayFiltros ? ' con los filtros aplicados' : '' }}, ordenados por nombre</caption>
                <thead class="bg-slate-100">
                    <tr>
                        <th scope="col" class="px-4 py-2">Nombre</th>
                        <th scope="col" class="px-4 py-2">Correo</th>
                        <th scope="col" class="px-4 py-2">Rol</th>
                        <th scope="col" class="px-4 py-2">Estado</th>
                        <th scope="col" class="px-4 py-2">Fecha de alta</th>
                        <th scope="col" class="px-4 py-2">Último acceso</th>
                        <th scope="col" class="px-4 py-2"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($usuarios as $usuario)
                        <tr class="border-t border-slate-200">
                            <th scope="row" class="px-4 py-2 font-medium">{{ $usuario->name }}</th>
                            <td class="px-4 py-2">{{ $usuario->email }}</td>
                            <td class="px-4 py-2">{{ $usuario->rol->etiqueta() }}</td>
                            <td class="px-4 py-2">{{ $usuario->activo ? 'Activo' : 'Desactivado' }}</td>
                            <td class="px-4 py-2">{{ $usuario->created_at?->timezone(config('app.display_timezone'))->format('d/m/Y') }}</td>
                            <td class="px-4 py-2">{{ $usuario->ultimo_acceso_en?->timezone(config('app.display_timezone'))->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                            <td class="px-4 py-2">
                                <a href="{{ route('usuarios.edit', $usuario) }}" class="inline-flex min-h-11 items-center font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Editar<span class="sr-only"> a {{ $usuario->name }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $usuarios->links() }}</div>
    @endif
@endsection
