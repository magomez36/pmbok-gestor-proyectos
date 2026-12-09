{{--
    Biblioteca de lecciones aprendidas del portafolio (spec 009, historia 5; FR-015, FR-016; research D-01): lecciones
    consolidadas de los proyectos cerrados. El proyecto solo se identifica a quien puede consultarlo.
--}}
@extends('layouts.app')

@section('titulo', 'Biblioteca de lecciones aprendidas')

@section('contenido')
    <x-ui.encabezado-pagina titulo="Biblioteca de lecciones aprendidas" id="titulo-pagina"
        descripcion="Lecciones consolidadas de los proyectos cerrados del portafolio, para aprovecharlas en los proyectos siguientes."
        :migas="[['Portafolio', route('proyectos.index')], ['Biblioteca de lecciones aprendidas']]" />

    <x-formulario.resumen-errores />

    <x-ui.barra-filtros :action="route('cierre.biblioteca')" etiqueta="Filtrar las lecciones" :activos="$filtros !== []">
        <x-formulario.campo name="q" type="search" label="Buscar" maxlength="100" :value="$filtros['q'] ?? ''" />
        <x-formulario.seleccion name="categoria" label="Categoría" :opciones="$categorias" vacia="Todas" :value="$filtros['categoria'] ?? null" />
        <x-formulario.seleccion name="tipo" label="Tipo" :opciones="['funciono' => 'Lo que funcionó', 'mejorar' => 'Lo que mejorar']" vacia="Todos" :value="$filtros['tipo'] ?? null" />
        <x-formulario.seleccion name="fase" label="Fase" :opciones="$fases" vacia="Todas" :value="$filtros['fase'] ?? null" />
        <x-formulario.seleccion name="dominio" label="Dominio de desempeño" :opciones="$dominios" vacia="Todos" :value="$filtros['dominio'] ?? null" />
    </x-ui.barra-filtros>

    @if ($lecciones->isEmpty())
        <x-ui.estado-vacio :titulo="$filtros === [] ? 'Todavía no hay lecciones en la biblioteca' : 'No hay lecciones con estos filtros'">
            {{ $filtros === []
                ? 'Las lecciones llegan aquí cuando un proyecto se cierra con sus lecciones consolidadas.'
                : 'Prueba con otras palabras o quita algún filtro.' }}
        </x-ui.estado-vacio>
    @else
        <p>{{ $lecciones->total() }} {{ $lecciones->total() === 1 ? 'lección' : 'lecciones' }}, de la más reciente a la más antigua.</p>

        <ul class="flex flex-col gap-6" role="list">
            @foreach ($lecciones as $leccion)
                @php($proyecto = $proyectos[$leccion->proyecto_id] ?? null)
                <li>
                    <x-ui.tarjeta :titulo="$leccion->titulo" :id="'leccion-'.$leccion->id">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.insignia :tipo="$leccion->es_positiva ? 'exito' : 'advertencia'">{{ $leccion->es_positiva ? 'Lo que funcionó' : 'Lo que mejorar' }}</x-ui.insignia>
                            <x-ui.insignia tipo="informacion">{{ $categorias[$leccion->categoria] ?? $leccion->categoria }}</x-ui.insignia>
                        </div>
                        <x-ui.datos class="mt-4">
                            <dt>Qué pasó</dt>
                            <dd>{{ $leccion->descripcion }}</dd>
                            <dt>Recomendación</dt>
                            <dd>{{ $leccion->recomendacion }}</dd>
                            <dt>Fase</dt>
                            <dd>{{ $leccion->fase->etiqueta() }}</dd>
                            <dt>Dominios</dt>
                            <dd>{{ collect($leccion->dominios)->map(fn ($d) => $d->etiqueta())->implode(', ') ?: '—' }}</dd>
                            <dt>Proyecto</dt>
                            <dd>
                                @if ($proyecto && $proyecto['visible'])
                                    <x-ui.enlace :href="route('proyectos.show', $proyecto['proyecto'])">{{ $proyecto['codigo'] }} · {{ $proyecto['nombre'] }}</x-ui.enlace>
                                @else
                                    Otro proyecto del portafolio
                                @endif
                                @if ($proyecto && $proyecto['anio'])
                                    (cerrado en {{ $proyecto['anio'] }})
                                @endif
                            </dd>
                        </x-ui.datos>
                    </x-ui.tarjeta>
                </li>
            @endforeach
        </ul>

        <x-ui.paginacion :paginador="$lecciones" />
    @endif
@endsection
