{{-- Catálogos de valores que usan los proyectos (spec 010, historia 4). Solo el Superadmin. --}}
@extends('layouts.app')

@include('cmi.partes.menu')

@section('titulo', 'Catálogos de valores')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Catálogos de valores"
        descripcion="Las opciones que eligen los gerentes en los formularios. Los valores no se borran: al desactivarlos dejan de ofrecerse y se siguen viendo donde ya se usaron."
        :migas="[['Cuadro de mando', route('cmi.index')], ['Catálogos de valores']]" />

    @foreach ($catalogos as $catalogo)
        <section aria-labelledby="titulo-{{ $catalogo->tipo }}" class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 id="titulo-{{ $catalogo->tipo }}" class="text-titulo-seccion font-semibold text-texto">{{ $catalogo->nombre }}</h2>
                <x-formulario.boton variante="secundario" :href="route('cmi.catalogos.valores.create', $catalogo)">Añadir un valor<span class="sr-only"> a {{ $catalogo->nombre }}</span></x-formulario.boton>
            </div>
            <x-ui.tabla :id="$catalogo->tipo" :titulo="$catalogo->nombre.': '.count($catalogo->valores).' '.(count($catalogo->valores) === 1 ? 'valor' : 'valores')">
                <x-slot:cabecera>
                    <th scope="col">Nombre</th>
                    <th scope="col">Estado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </x-slot:cabecera>
                @foreach ($catalogo->valores as $valor)
                    <tr>
                        <th scope="row">{{ $valor['nombre'] }}</th>
                        <td><x-ui.insignia :tipo="$valor['activo'] ? 'exito' : 'neutro'">{{ $valor['activo'] ? 'Activo' : 'Inactivo' }}</x-ui.insignia></td>
                        <td><x-ui.enlace :href="route('cmi.catalogos.valores.edit', [$catalogo, $valor['clave']])">Editar<span class="sr-only"> {{ $valor['nombre'] }}</span></x-ui.enlace></td>
                    </tr>
                @endforeach
            </x-ui.tabla>
        </section>
    @endforeach
@endsection
