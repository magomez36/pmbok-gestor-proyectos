{{--
    Estructura común de las pantallas del cierre de un proyecto (spec 009, FR-018; research D-14): indicador del ciclo
    de vida, encabezado con migas, resumen de errores, navegación de la fase y aviso de solo lectura.
    Uso: @extends('cierre.partes.pagina', ['titulo' => …, 'descripcion' => …, 'actual' => 'informe', 'migas' => [[texto, url]]])
    actual: pantalla de la navegación (null en los formularios, que se abandonan con "Cancelar").
    impedimento: motivo por el que la pantalla está en modo lectura (el controlador lo calcula; null si se puede cambiar).
    Secciones: acciones (botones del encabezado) y cierre (contenido).
--}}
@extends('layouts.app')

@section('titulo', $titulo.' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    @php
        $enResumen = ($actual ?? null) === 'resumen';
        $rastro = [
            ['Portafolio', route('proyectos.index')],
            [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)],
            ...($enResumen ? [] : [['Cierre', route('cierre.resumen', $proyecto)]]),
            ...($migas ?? []),
            [$titulo],
        ];
    @endphp

    <x-ui.encabezado-pagina :titulo="$titulo" id="titulo-pagina" :descripcion="$descripcion ?? null" :migas="$rastro">
        @hasSection('acciones')
            <x-slot:acciones>@yield('acciones')</x-slot:acciones>
        @endif
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />
    @foreach (['cierre', 'fase'] as $campo)
        <x-formulario.error :id="'campo-'.$campo" :mensaje="$errors->first($campo)" />
    @endforeach

    @if (isset($actual))
        @include('cierre.partes.navegacion')
    @endif

    @if (filled($impedimento ?? null))
        <x-ui.alerta titulo="Solo lectura"><p>{{ $impedimento }}</p></x-ui.alerta>
    @endif

    @yield('cierre')
@endsection
