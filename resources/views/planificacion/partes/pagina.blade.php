{{--
    Estructura común de las pantallas de la planificación (spec 006, FR-030; research D-17): indicador del ciclo de vida,
    encabezado con migas, resumen de errores, navegación de la fase y aviso de solo lectura.
    Uso: @extends('planificacion.partes.pagina', ['titulo' => …, 'descripcion' => …, 'actual' => 'equipo', 'migas' => [[texto, url]]])
    actual: pantalla de la navegación (null en los formularios, que se abandonan con "Cancelar").
    impedimento: motivo por el que la pantalla está en modo lectura (el controlador lo calcula; null si se puede cambiar).
    sinEncabezado: true si el único <h1> lo pone x-ui.confirmacion (modo página).
    Secciones: acciones (botones del encabezado) y planificacion (contenido).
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
            ...($enResumen ? [] : [['Planificación', route('planificacion.resumen', $proyecto)]]),
            ...($migas ?? []),
            [$titulo],
        ];
    @endphp

    @if ($sinEncabezado ?? false)
        {{-- Pantallas cuyo único <h1> lo pone x-ui.confirmacion (modo página). --}}
        <x-ui.migas :items="$rastro" />
    @else
        <x-ui.encabezado-pagina :titulo="$titulo" id="titulo-pagina" :descripcion="$descripcion ?? null" :migas="$rastro">
            @hasSection('acciones')
                <x-slot:acciones>@yield('acciones')</x-slot:acciones>
            @endif
        </x-ui.encabezado-pagina>
    @endif

    <x-formulario.resumen-errores />
    @foreach (['planificacion', 'miembro', 'elemento', 'actividad', 'partida', 'raci', 'riesgo', 'comunicacion', 'criterio', 'aprobacion'] as $campo)
        <x-formulario.error :id="'campo-'.$campo" :mensaje="$errors->first($campo)" />
    @endforeach

    @if (isset($actual))
        @include('planificacion.partes.navegacion')
    @endif

    @if (filled($impedimento ?? null))
        @include('planificacion.partes.solo-lectura', ['motivo' => $impedimento])
    @endif

    @yield('planificacion')
@endsection
