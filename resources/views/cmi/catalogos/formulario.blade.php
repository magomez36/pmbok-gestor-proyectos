{{-- Alta o edición de un valor de catálogo (spec 010, FR-008). valor: el que se edita, o null en el alta. --}}
@extends('layouts.app')

@include('cmi.partes.menu')

@php($titulo = $valor ? 'Editar '.$valor['nombre'] : 'Añadir un valor')

@section('titulo', $titulo.' · '.$catalogo->nombre)

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$titulo" id="titulo-formulario" :descripcion="'Catálogo: '.$catalogo->nombre.'.'"
        :migas="[['Cuadro de mando', route('cmi.index')], ['Catálogos de valores', route('cmi.catalogos.index')], [$titulo]]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$valor ? route('cmi.catalogos.valores.update', [$catalogo, $valor['clave']]) : route('cmi.catalogos.valores.store', $catalogo)"
            :metodo="$valor ? 'PUT' : 'POST'" titulo="titulo-formulario">
            <x-formulario.campo name="nombre" label="Nombre" maxlength="60" autocomplete="off" :value="$valor['nombre'] ?? null"
                :ayuda="$valor ? 'También cambia en los registros que ya lo usan. Hasta 60 caracteres.' : 'Como lo verán los gerentes. Hasta 60 caracteres.'" requerido />
            @if ($valor)
                <x-formulario.opciones name="activo" legend="Estado" :value="$valor['activo'] ? '1' : '0'" requerido
                    :opciones="['1' => ['Activo', 'Se puede elegir en los formularios.'], '0' => ['Inactivo', 'Deja de ofrecerse; los registros que lo tienen lo conservan.']]" />
            @endif
            <x-formulario.acciones>
                <x-formulario.boton>{{ $valor ? 'Guardar los cambios' : 'Añadir el valor' }}</x-formulario.boton>
                <x-ui.enlace :href="route('cmi.catalogos.index')">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
