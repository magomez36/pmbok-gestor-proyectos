{{-- Edición de un proyecto por el Superadmin: datos generales, gerente y pausa (spec 003, historia 1; FR-003, FR-006). --}}
@extends('layouts.app')

@section('titulo', 'Editar '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="'Editar '.$proyecto->descripcionCorta()" id="titulo-formulario"
        descripcion="Datos generales, gerente asignado y estado del proyecto. La fase la cambia su gerente."
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Editar']]" />

    <x-formulario.resumen-errores />

    @if ($gerenteDesactivado)
        <x-ui.alerta tipo="advertencia" titulo="Gerente desactivado">
            El gerente actual, {{ $gerenteDesactivado->name }}, tiene la cuenta desactivada. Asigna otro gerente para que alguien pueda gestionar el proyecto.
        </x-ui.alerta>
    @endif

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('proyectos.update', $proyecto)" metodo="PUT" titulo="titulo-formulario">
            <x-ui.datos>
                <dt>Código</dt>
                <dd>{{ $proyecto->codigo }}</dd>
            </x-ui.datos>
            @include('portafolio.proyectos._campos', ['proyecto' => $proyecto])
            <x-formulario.opciones name="estado" legend="Estado" :value="$proyecto->estado" requerido
                :opciones="collect($estados)->mapWithKeys(fn ($estado) => [$estado->value => [$estado->etiqueta(), $estado->descripcion()]])->all()" />
            <x-formulario.acciones>
                <x-formulario.boton>Guardar cambios</x-formulario.boton>
                <x-ui.enlace :href="route('proyectos.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
