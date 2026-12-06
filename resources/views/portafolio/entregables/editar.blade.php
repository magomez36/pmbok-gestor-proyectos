{{-- Edición de un entregable de fase (spec 003, FR-014): la fase y el modo no cambian. --}}
@extends('layouts.app')

@section('titulo', 'Editar '.$definicion->nombre)

@section('contenido')
    <x-ui.encabezado-pagina :titulo="'Editar '.$definicion->nombre" id="titulo-formulario"
        descripcion="Los cambios cuentan al momento en todos los proyectos que están en esta fase."
        :migas="[['Entregables por fase', route('entregables.index')], ['Editar']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('entregables.update', $definicion)" metodo="PUT" titulo="titulo-formulario">
            <x-ui.datos>
                <dt>Fase</dt>
                <dd>{{ $definicion->fase->etiqueta() }}</dd>
                <dt>Cómo se cumple</dt>
                <dd>{{ $definicion->esManual() ? 'Manual: lo marca el gerente con un comentario.' : 'Automático: lo marca la spec '.$definicion->spec.' cuando se cumple.' }}</dd>
            </x-ui.datos>
            @include('portafolio.entregables._campos', ['definicion' => $definicion])
            <x-formulario.opciones name="activo" legend="Estado" requerido :value="$definicion->activo ? '1' : '0'"
                :opciones="['1' => ['Activo', 'Se muestra en los proyectos y, si es obligatorio, se exige para avanzar.'], '0' => ['Inactivo', 'Deja de mostrarse y de contar en los proyectos; lo ya registrado se conserva.']]" />
            <x-formulario.campo name="orden" label="Orden en la fase" type="number" min="0" max="100000" step="1" inputmode="numeric"
                :value="$definicion->orden" ayuda="Los entregables se muestran de menor a mayor." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>Guardar cambios</x-formulario.boton>
                <x-ui.enlace :href="route('entregables.index')">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
