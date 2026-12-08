{{-- Metas y umbrales de los indicadores por perspectiva (spec 010, historia 3). Solo el Superadmin. --}}
@extends('layouts.app')

@include('cmi.partes.menu')

@use('App\Services\Cmi\FormatoIndicador')

@section('titulo', 'Metas y umbrales')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Metas y umbrales"
        descripcion="Deciden el semáforo de cada indicador en todos los proyectos. Los cambios cuentan al momento."
        :migas="[['Cuadro de mando', route('cmi.index')], ['Metas y umbrales']]" />

    @foreach (App\Models\Enums\PerspectivaCmi::cases() as $perspectiva)
        <section aria-labelledby="titulo-{{ $perspectiva->value }}" class="flex flex-col gap-4">
            <h2 id="titulo-{{ $perspectiva->value }}" class="text-titulo-seccion font-semibold text-texto">{{ $perspectiva->etiqueta() }}</h2>
            <x-ui.tabla :id="$perspectiva->value" :titulo="'Indicadores de la perspectiva '.mb_strtolower($perspectiva->etiqueta())">
                <x-slot:cabecera>
                    <th scope="col">Indicador</th>
                    <th scope="col">Sentido</th>
                    <th scope="col">Meta</th>
                    <th scope="col">Umbral verde</th>
                    <th scope="col">Umbral amarillo</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </x-slot:cabecera>
                @foreach ($indicadores->where('perspectiva', $perspectiva) as $indicador)
                    <tr>
                        <th scope="row">{{ $indicador->nombre }}</th>
                        <td>{{ $indicador->sentido->etiqueta() }}</td>
                        <td>{{ FormatoIndicador::texto($indicador->unidad, $indicador->meta) }}</td>
                        <td>{{ FormatoIndicador::texto($indicador->unidad, $indicador->umbral_verde) }}</td>
                        <td>{{ FormatoIndicador::texto($indicador->unidad, $indicador->umbral_amarillo) }}</td>
                        <td><x-ui.enlace :href="route('cmi.indicadores.edit', $indicador)">Editar<span class="sr-only"> {{ $indicador->nombre }}</span></x-ui.enlace></td>
                    </tr>
                @endforeach
            </x-ui.tabla>
        </section>
    @endforeach
@endsection
