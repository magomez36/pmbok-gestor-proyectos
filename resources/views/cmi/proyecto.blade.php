{{-- Cuadro de mando de un proyecto (spec 005, historia 1; spec 010, historias 1 y 5). --}}
@extends('layouts.app')

@include('cmi.partes.menu')

@section('titulo', 'Cuadro de mando de '.$proyecto->descripcionCorta())

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@php
    $completos = count(array_filter($entregables, fn ($entregable) => $entregable->completado));
    $pendientes = count($entregables) - $completos;
@endphp

@section('contenido')
    <x-ui.encabezado-pagina :titulo="'Cuadro de mando: '.$proyecto->nombre"
        :descripcion="'Proyecto '.$proyecto->codigo.' · Gerente: '.($proyecto->gerente?->name ?? 'Sin gerente')"
        :migas="[['Cuadro de mando', route('cmi.index')], [$proyecto->descripcionCorta()]]">
        <x-slot:acciones>
            @if ($registraSatisfaccion)
                <x-formulario.boton :href="route('cmi.satisfaccion.create', $proyecto)">Registrar la satisfacción del sponsor</x-formulario.boton>
            @endif
            <x-formulario.boton variante="secundario" :href="route('proyectos.show', $proyecto)">Ver el detalle del proyecto</x-formulario.boton>
            <x-formulario.boton variante="secundario" :href="route('cmi.proyecto.exportar', [$proyecto, 'pdf'])">Descargar en PDF</x-formulario.boton>
            <x-formulario.boton variante="secundario" :href="route('cmi.proyecto.exportar', [$proyecto, 'xlsx'])">Descargar en Excel</x-formulario.boton>
        </x-slot:acciones>
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />
    <x-formulario.error id="campo-proyecto" :mensaje="$errors->first('proyecto')" />

    <x-ui.tarjeta titulo="Salud del proyecto" id="titulo-salud">
        <p class="flex flex-wrap items-center gap-2">
            <x-ui.semaforo :estado="$ficha->salud->semaforo->value">{{ $ficha->salud->explicacion }}</x-ui.semaforo>
            <x-ui.insignia :tipo="$proyecto->estado->tipoInsignia()">{{ $proyecto->estado->etiqueta() }}</x-ui.insignia>
        </p>
        <p class="text-pequeno text-texto-secundario">
            @if ($ficha->desempeno->fechaCorte && $ficha->salud->medida)
                Es el peor resultado entre costo y cronograma. Datos al <x-ui.fecha :valor="$ficha->desempeno->fechaCorte" formato="fecha" />
            @else
                El costo y el cronograma se miden desde la fase de Ejecución.
            @endif
        </p>
        @if ($ficha->alertas !== [])
            <x-ui.alerta tipo="advertencia" titulo="Necesita atención">
                <ul class="list-disc ps-5">
                    @foreach ($ficha->alertas as $alerta)
                        <li>{{ $alerta }}</li>
                    @endforeach
                </ul>
            </x-ui.alerta>
        @endif
    </x-ui.tarjeta>

    <section aria-labelledby="titulo-indicadores" class="flex flex-col gap-4">
        <h2 id="titulo-indicadores" class="text-titulo-seccion font-semibold text-texto">Indicadores</h2>
        <x-ui.indicadores>
            <x-ui.indicador etiqueta="Fase actual" :valor="$proyecto->fase->etiqueta()" />
            @if ($ficha->dias === null)
                <x-ui.indicador etiqueta="Cerrado el" :valor="App\Support\Fechas::formatear($proyecto->cerrado_en, 'fecha')" />
            @else
                <x-ui.indicador etiqueta="Días en la fase" :valor="$ficha->dias" />
            @endif
            <x-ui.indicador etiqueta="Entregables completos" :valor="$completos" />
            <x-ui.indicador etiqueta="Entregables pendientes" :valor="$pendientes" />
            @include('cmi.partes.indice', ['etiqueta' => 'Desempeño del costo (CPI)', 'valor' => $ficha->desempeno->cpi, 'semaforo' => $ficha->salud->costo])
            @include('cmi.partes.indice', ['etiqueta' => 'Desempeño del cronograma (SPI)', 'valor' => $ficha->desempeno->spi, 'semaforo' => $ficha->salud->cronograma])
        </x-ui.indicadores>
    </section>

    <section aria-labelledby="titulo-perspectivas" class="flex flex-col gap-bloque">
        <h2 id="titulo-perspectivas" class="text-titulo-seccion font-semibold text-texto">Cuadro de mando integral</h2>
        @foreach ($perspectivas as $perspectiva => $indicadores)
            @includeWhen($indicadores !== [], 'cmi.partes.perspectiva', ['perspectiva' => App\Models\Enums\PerspectivaCmi::from($perspectiva)])
        @endforeach
    </section>

    <section aria-labelledby="titulo-entregables" class="flex flex-col gap-4">
        <h2 id="titulo-entregables" class="text-titulo-seccion font-semibold text-texto">Entregables de {{ $proyecto->fase->etiqueta() }}</h2>
        <x-ui.tabla id="entregables" :vacia="$entregables === []" :titulo="$completos.' de '.count($entregables).' completos, en el orden del catálogo'">
            <x-slot:cabecera>
                <th scope="col">Entregable</th>
                <th scope="col">Tipo</th>
                <th scope="col">Estado</th>
            </x-slot:cabecera>
            @foreach ($entregables as $entregable)
                <tr>
                    <th scope="row">{{ $entregable->definicion->nombre }}</th>
                    <td><x-ui.insignia :tipo="$entregable->definicion->obligatorio ? 'primario' : 'neutro'">{{ $entregable->definicion->obligatorio ? 'Obligatorio' : 'Opcional' }}</x-ui.insignia></td>
                    <td><x-ui.insignia :tipo="$entregable->completado ? 'exito' : 'advertencia'">{{ $entregable->completado ? 'Completo' : 'Pendiente' }}</x-ui.insignia></td>
                </tr>
            @endforeach
            <x-slot:vacio>
                <x-ui.estado-vacio titulo="Esta fase no tiene entregables activos.">
                    El Superadmin define los entregables de cada fase. Sin ninguno, no hay nada pendiente aquí.
                </x-ui.estado-vacio>
            </x-slot:vacio>
        </x-ui.tabla>
    </section>
@endsection
