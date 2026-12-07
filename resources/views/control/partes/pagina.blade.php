{{--
    Estructura común de las pantallas de Seguimiento y control (spec 008): ciclo de vida, encabezado, errores y navegación.
    Uso: @extends('control.partes.pagina', ['titulo' => …, 'descripcion' => …, 'actual' => 'cambios', 'migas' => [[texto, url]]])
    actual: pantalla de la navegación; null en los formularios, que se abandonan con "Cancelar".
    Secciones: acciones (botones del encabezado) y control (contenido).
--}}
@extends('layouts.app')

@section('titulo', $titulo.' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$titulo" id="titulo-pagina" :descripcion="$descripcion ?? null"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ...($migas ?? []), [$titulo]]">
        @hasSection('acciones')
            <x-slot:acciones>@yield('acciones')</x-slot:acciones>
        @endif
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />
    @foreach (['proyecto', 'cambio', 'leccion'] as $campo)
        <x-formulario.error :id="'campo-'.$campo" :mensaje="$errors->first($campo)" />
    @endforeach

    @isset($actual)
        @include('control.partes.navegacion')
        @if ($proyecto->estaCerrado())
            <x-ui.alerta titulo="Solo lectura">{{ App\Services\Control\ReglasControl::MENSAJE_CERRADO }}</x-ui.alerta>
        @endif
    @endisset

    @yield('control')
@endsection
