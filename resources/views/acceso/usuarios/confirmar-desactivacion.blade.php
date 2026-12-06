{{-- Confirmación de la desactivación (spec 002, FR-017): explica los efectos y enfoca la acción segura. --}}
@extends('layouts.app')

@section('titulo', 'Desactivar usuario')

@section('contenido')
    <x-ui.migas :items="[['Usuarios', route('usuarios.index')], [$usuario->name, route('usuarios.edit', $usuario)], ['Desactivar']]" />

    <x-ui.confirmacion
        :titulo="'¿Desactivar a '.$usuario->name.'?'"
        :action="route('usuarios.desactivar', $usuario)"
        :cancelar="route('usuarios.edit', $usuario)"
        confirmar="Sí, desactivar la cuenta"
        id="desactivar">
        <ul>
            <li>{{ $usuario->name }} ({{ $usuario->email }}) no podrá iniciar sesión, y si ahora tiene una sesión abierta, saldrá del sistema en su siguiente acción.</li>
            <li>Su historial y los registros de la bitácora se conservan.</li>
            <li>Podrás reactivar la cuenta cuando quieras.</li>
        </ul>
    </x-ui.confirmacion>
@endsection
