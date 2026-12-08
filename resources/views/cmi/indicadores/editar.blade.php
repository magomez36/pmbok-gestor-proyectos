{{-- Meta y umbrales de un indicador (spec 010, FR-007). --}}
@extends('layouts.app')

@include('cmi.partes.menu')

@section('titulo', 'Editar '.$indicador->nombre)

@php($mayorEsMejor = $indicador->sentido === App\Models\Enums\SentidoIndicador::MayorEsMejor)

@section('contenido')
    <x-ui.encabezado-pagina :titulo="'Editar '.$indicador->nombre" id="titulo-formulario" :descripcion="$indicador->descripcion"
        :migas="[['Cuadro de mando', route('cmi.index')], ['Metas y umbrales', route('cmi.indicadores.index')], ['Editar']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('cmi.indicadores.update', $indicador)" metodo="PUT" titulo="titulo-formulario">
            <x-ui.datos>
                <dt>Perspectiva</dt>
                <dd>{{ $indicador->perspectiva->etiqueta() }}</dd>
                <dt>Unidad</dt>
                <dd>{{ $indicador->unidad->etiqueta() }}</dd>
                <dt>Sentido</dt>
                <dd>{{ $indicador->sentido->etiqueta() }}</dd>
            </x-ui.datos>
            @foreach ([
                'meta' => ['Meta', 'El valor que se quiere alcanzar.'],
                'umbral_verde' => ['Umbral verde', $mayorEsMejor ? 'Verde desde este valor hacia arriba.' : 'Verde hasta este valor.'],
                'umbral_amarillo' => ['Umbral amarillo', $mayorEsMejor ? 'Amarillo desde este valor hasta el verde; por debajo, rojo.' : 'Amarillo desde el verde hasta este valor; por encima, rojo.'],
            ] as $campo => [$etiqueta, $ayuda])
                <x-formulario.campo :name="$campo" :label="$etiqueta" type="number" step="0.01" :min="$limites[0]" :max="$limites[1]" inputmode="decimal"
                    :value="$indicador->{$campo}" :ayuda="$ayuda" requerido />
            @endforeach
            <x-formulario.acciones>
                <x-formulario.boton>Guardar los cambios</x-formulario.boton>
                <x-ui.enlace :href="route('cmi.indicadores.index')">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
