{{-- Plantilla común de las páginas de error en español (spec 002, contracts/rutas-http.md; research D-17). --}}
@extends('layouts.app')

@section('titulo', $titulo)

@section('contenido')
    <div class="flex max-w-lectura flex-col gap-3">
        <p class="text-pequeno font-semibold text-texto-secundario">Error {{ $codigo }}</p>
        <h1 class="text-titulo-pagina font-bold text-texto">{{ $titulo }}</h1>
        <p class="text-texto">{{ $mensaje }}</p>
        <p class="mt-3"><x-formulario.boton :href="$enlace">{{ $textoEnlace }}</x-formulario.boton></p>
    </div>
@endsection
