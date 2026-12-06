{{-- Panel del gerente de proyecto (spec 002, historia 6; FR-031). La 003 lista aquí sus proyectos. --}}
@extends('layouts.app')

@section('titulo', 'Mis proyectos')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Mis proyectos" />

    <x-ui.estado-vacio titulo="Todavía no tienes proyectos asignados." class="max-w-lectura">
        Cuando la PMO te asigne un proyecto aparecerá aquí, y podrás gestionar sus fases desde el inicio hasta el cierre.
    </x-ui.estado-vacio>
@endsection
