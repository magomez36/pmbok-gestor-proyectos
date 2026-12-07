{{-- Detalle de un proyecto (spec 003; contracts/rutas-http.md → "Portafolio"): fase actual y sus acciones, accesos de las demás specs, datos generales e historial. --}}
@extends('layouts.app')

@section('titulo', $proyecto->descripcionCorta())

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$proyecto->nombre" :descripcion="'Proyecto '.$proyecto->codigo"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta()]]">
        @can('administrar', $proyecto)
            <x-slot:acciones>
                <x-formulario.boton variante="secundario" :href="route('proyectos.edit', $proyecto)">Editar el proyecto</x-formulario.boton>
            </x-slot:acciones>
        @endcan
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />

    @include('portafolio.proyectos._fase-actual')

    @include('portafolio.proyectos._accesos')

    <x-ui.tarjeta titulo="Datos generales" id="titulo-datos">
        <x-ui.datos>
            <dt>Código</dt>
            <dd>{{ $proyecto->codigo }}</dd>
            <dt>Gerente</dt>
            <dd>
                {{ $proyecto->gerente?->name ?? 'Sin gerente' }}
                @if ($proyecto->gerente && ! $proyecto->gerente->activo)
                    <x-ui.insignia tipo="advertencia">Cuenta desactivada</x-ui.insignia>
                @endif
            </dd>
            <dt>Fase actual</dt>
            <dd><x-ui.insignia tipo="primario">{{ $proyecto->fase->etiqueta() }}</x-ui.insignia> desde el <x-ui.fecha :valor="$proyecto->fase_iniciada_en" formato="fecha" /></dd>
            <dt>Estado</dt>
            <dd><x-ui.insignia :tipo="$proyecto->estado->tipoInsignia()">{{ $proyecto->estado->etiqueta() }}</x-ui.insignia></dd>
            @if ($proyecto->cerrado_en)
                <dt>Cerrado el</dt>
                <dd><x-ui.fecha :valor="$proyecto->cerrado_en" formato="fecha" /></dd>
            @endif
            <dt>Descripción</dt>
            <dd>{{ $proyecto->descripcion ?? 'Sin descripción.' }}</dd>
            <dt>Creado el</dt>
            <dd><x-ui.fecha :valor="$proyecto->created_at" formato="fecha" /></dd>
        </x-ui.datos>
    </x-ui.tarjeta>

    @include('portafolio.proyectos._historial')
@endsection
