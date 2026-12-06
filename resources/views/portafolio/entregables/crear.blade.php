{{-- Alta de un entregable de fase (spec 003, FR-014; research D-04): se crea manual y activo. --}}
@extends('layouts.app')

@section('titulo', 'Nuevo entregable')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Nuevo entregable" id="titulo-formulario"
        descripcion="Se crea activo y en modo manual: el gerente de cada proyecto lo marca como completo con un comentario."
        :migas="[['Entregables por fase', route('entregables.index')], ['Nuevo entregable']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('entregables.store')" titulo="titulo-formulario">
            <x-formulario.seleccion name="fase" label="Fase" :opciones="$fases" :value="$fase" vacia="Elige una fase" requerido />
            @include('portafolio.entregables._campos', ['definicion' => null])
            <x-formulario.campo name="orden" label="Orden en la fase" type="number" min="0" max="100000" step="1" inputmode="numeric"
                ayuda="Opcional. Los entregables se muestran de menor a mayor; si lo dejas vacío, va al final de la fase." />
            <x-formulario.acciones>
                <x-formulario.boton>Crear entregable</x-formulario.boton>
                <x-ui.enlace :href="route('entregables.index')">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
