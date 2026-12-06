{{-- Plantilla común de las páginas de error en español (spec 002, contracts/rutas-http.md; research D-17). --}}
@extends('layouts.app')

@section('titulo', $titulo)

@section('contenido')
    <div class="max-w-xl">
        <p class="text-sm font-semibold text-slate-700">Error {{ $codigo }}</p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $titulo }}</h1>
        <p class="mt-3 text-slate-800">{{ $mensaje }}</p>
        <p class="mt-6">
            <a href="{{ $enlace }}" class="inline-flex min-h-11 items-center rounded-md bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                {{ $textoEnlace }}
            </a>
        </p>
    </div>
@endsection
