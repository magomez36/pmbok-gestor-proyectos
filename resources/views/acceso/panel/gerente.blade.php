{{-- Panel del gerente de proyecto (spec 002, historia 6; FR-031). La 003 lista aquí sus proyectos. --}}
@extends('layouts.app')

@section('titulo', 'Mis proyectos')

@section('contenido')
    <h1 class="mb-6 text-2xl font-bold text-slate-900">Mis proyectos</h1>

    <div class="max-w-xl rounded-md border border-slate-300 bg-white p-6">
        <p class="mb-2 font-medium">Todavía no tienes proyectos asignados.</p>
        <p class="text-slate-700">Cuando la PMO te asigne un proyecto aparecerá aquí, y podrás gestionar sus fases desde el inicio hasta el cierre.</p>
    </div>
@endsection
