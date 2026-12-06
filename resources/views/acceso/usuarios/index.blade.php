{{-- Listado de usuarios con búsqueda y filtros (spec 002, historia 3; contracts/rutas-http.md → "Usuarios"). --}}
@extends('layouts.app')

@section('titulo', 'Usuarios')

@php($hayFiltros = collect($filtros)->filter(fn ($valor) => filled($valor))->isNotEmpty())

@section('contenido')
    <x-ui.encabezado-pagina titulo="Usuarios" descripcion="Cuentas con acceso al sistema, su rol y su estado.">
        <x-slot:acciones>
            <x-formulario.boton :href="route('usuarios.create')">Nuevo usuario</x-formulario.boton>
        </x-slot:acciones>
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />

    <x-ui.barra-filtros :action="route('usuarios.index')" etiqueta="Filtrar usuarios" :activos="$hayFiltros">
        <x-formulario.campo name="buscar" type="search" label="Buscar por nombre o correo" :value="$filtros['buscar'] ?? ''" maxlength="100" autocomplete="off" />
        <x-formulario.seleccion name="rol" label="Rol" vacia="Todos" :value="$filtros['rol'] ?? null"
            :opciones="collect($roles)->mapWithKeys(fn ($rol) => [$rol->value => $rol->etiqueta()])->all()" />
        <x-formulario.seleccion name="estado" label="Estado" vacia="Todos" :value="$filtros['estado'] ?? null"
            :opciones="['activos' => 'Activos', 'desactivados' => 'Desactivados']" />
    </x-ui.barra-filtros>

    <x-ui.tabla id="usuarios" :vacia="$usuarios->isEmpty()"
        :titulo="$usuarios->total().' '.($usuarios->total() === 1 ? 'usuario' : 'usuarios').($hayFiltros ? ' con los filtros aplicados' : '').', ordenados por nombre'">
        <x-slot:cabecera>
            <th scope="col">Nombre</th>
            <th scope="col">Correo</th>
            <th scope="col">Rol</th>
            <th scope="col">Estado</th>
            <th scope="col">Fecha de alta</th>
            <th scope="col">Último acceso</th>
            <th scope="col"><span class="sr-only">Acciones</span></th>
        </x-slot:cabecera>

        @foreach ($usuarios as $usuario)
            <tr>
                <th scope="row">{{ $usuario->name }}</th>
                <td>{{ $usuario->email }}</td>
                <td>{{ $usuario->rol->etiqueta() }}</td>
                <td><x-ui.insignia :tipo="$usuario->activo ? 'exito' : 'neutro'">{{ $usuario->activo ? 'Activo' : 'Desactivado' }}</x-ui.insignia></td>
                <td>{{ $usuario->created_at?->timezone(config('app.display_timezone'))->format('d/m/Y') }}</td>
                <td>{{ $usuario->ultimo_acceso_en?->timezone(config('app.display_timezone'))->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                <td>
                    <x-ui.enlace :href="route('usuarios.edit', $usuario)" class="inline-flex min-h-11 items-center">Editar<span class="sr-only"> a {{ $usuario->name }}</span></x-ui.enlace>
                </td>
            </tr>
        @endforeach

        <x-slot:vacio>
            @if ($hayFiltros)
                <x-ui.estado-vacio titulo="No hay usuarios que coincidan con los filtros.">
                    Prueba con otro nombre o correo, o cambia el rol o el estado.
                    <x-slot:acciones><x-formulario.boton variante="secundario" :href="route('usuarios.index')">Quitar filtros</x-formulario.boton></x-slot:acciones>
                </x-ui.estado-vacio>
            @else
                <x-ui.estado-vacio titulo="Todavía no hay usuarios.">
                    Crea la primera cuenta: la persona recibirá un correo para establecer su contraseña.
                    <x-slot:acciones><x-formulario.boton :href="route('usuarios.create')">Crear el primer usuario</x-formulario.boton></x-slot:acciones>
                </x-ui.estado-vacio>
            @endif
        </x-slot:vacio>
    </x-ui.tabla>

    <x-ui.paginacion :paginador="$usuarios" />
@endsection
