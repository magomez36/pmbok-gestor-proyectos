{{-- Cuadro de mando del portafolio o de los proyectos de un gerente (spec 005, historias 2 y 3; spec 010, historias 2 y 5). Solo lectura. --}}
@extends('layouts.app')

@include('cmi.partes.menu')

@php($titulo = $esSuperadmin ? 'Cuadro de mando del portafolio' : 'Mi cuadro de mando')

@section('titulo', $titulo)

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$titulo"
        :descripcion="$esSuperadmin ? 'Salud, fase y gerente de todos los proyectos, y cuáles necesitan atención.' : 'Salud y fase de tus proyectos, y cuáles necesitan atención.'">
        <x-slot:acciones>
            @can('viewAny', App\Models\IndicadorKpi::class)
                <x-formulario.boton variante="secundario" :href="route('cmi.indicadores.index')">Metas y umbrales</x-formulario.boton>
                <x-formulario.boton variante="secundario" :href="route('cmi.catalogos.index')">Catálogos de valores</x-formulario.boton>
            @endcan
            <x-formulario.boton variante="secundario" :href="route('cmi.exportar', 'pdf')">Descargar en PDF</x-formulario.boton>
            <x-formulario.boton variante="secundario" :href="route('cmi.exportar', 'xlsx')">Descargar en Excel</x-formulario.boton>
        </x-slot:acciones>
    </x-ui.encabezado-pagina>

    @if ($resumen->fichas === [])
        @if ($esSuperadmin)
            <x-ui.estado-vacio titulo="Todavía no hay proyectos en el portafolio.">
                Aquí verás la salud de cada proyecto y cómo se reparten por fase y por gerente. Crea el primero para empezar.
                <x-slot:acciones><x-formulario.boton :href="route('proyectos.create')">Nuevo proyecto</x-formulario.boton></x-slot:acciones>
            </x-ui.estado-vacio>
        @else
            <x-ui.estado-vacio titulo="Todavía no tienes proyectos asignados.">
                Cuando la PMO te asigne un proyecto, aquí verás su salud, su fase y sus entregables.
            </x-ui.estado-vacio>
        @endif
    @else
        <section aria-labelledby="titulo-resumen" class="flex flex-col gap-4">
            <h2 id="titulo-resumen" class="text-titulo-seccion font-semibold text-texto">Resumen</h2>
            <x-ui.indicadores>
                <x-ui.indicador etiqueta="Proyectos abiertos" :valor="$resumen->abiertos" />
                @include('cmi.partes.por-salud')
                <x-ui.indicador etiqueta="Cerrados" :valor="$resumen->cerrados" />
            </x-ui.indicadores>
        </section>

        <section aria-labelledby="titulo-presupuesto" class="flex flex-col gap-4">
            <h2 id="titulo-presupuesto" class="text-titulo-seccion font-semibold text-texto">Presupuesto</h2>
            <x-ui.indicadores>
                <x-ui.indicador etiqueta="Presupuesto total" :valor="App\Support\Dinero::formatear($resumen->presupuesto)" />
                <x-ui.indicador etiqueta="Ejecutado" :valor="App\Support\Dinero::formatear($resumen->ejecutado)" />
                <x-ui.indicador etiqueta="Parte ejecutada" :valor="App\Services\Cmi\FormatoIndicador::texto(App\Models\Enums\UnidadIndicador::Porcentaje, $resumen->porcentajeEjecutado())" />
            </x-ui.indicadores>
            <p class="text-pequeno text-texto-secundario">Suma de los proyectos abiertos y cerrados. Cuentan los que ya tienen aprobada la línea base de costo.</p>
        </section>

        <section aria-labelledby="titulo-alertas" class="flex flex-col gap-4">
            <h2 id="titulo-alertas" class="text-titulo-seccion font-semibold text-texto">Proyectos con alertas</h2>
            <x-ui.tabla id="alertas" :vacia="$resumen->conAlertas === []"
                :titulo="count($resumen->conAlertas).' '.(count($resumen->conAlertas) === 1 ? 'proyecto necesita' : 'proyectos necesitan').' atención, de peor a mejor salud'">
                <x-slot:cabecera>
                    <th scope="col">Proyecto</th>
                    @if ($esSuperadmin)
                        <th scope="col">Gerente</th>
                    @endif
                    <th scope="col">Salud</th>
                    <th scope="col">Motivos</th>
                </x-slot:cabecera>
                @foreach ($resumen->conAlertas as $ficha)
                    <tr>
                        <th scope="row"><x-ui.enlace :href="route('cmi.proyecto', $ficha->proyecto)">{{ $ficha->proyecto->descripcionCorta() }}</x-ui.enlace></th>
                        @if ($esSuperadmin)
                            <td>{{ $ficha->proyecto->gerente?->name ?? 'Sin gerente' }}</td>
                        @endif
                        <td><x-ui.semaforo :estado="$ficha->salud->semaforo->value">{{ $ficha->salud->semaforo->etiqueta() }}</x-ui.semaforo></td>
                        <td>{{ implode(' · ', $ficha->alertas) }}</td>
                    </tr>
                @endforeach
                <x-slot:vacio>
                    <x-ui.estado-vacio titulo="Ningún proyecto necesita atención.">
                        Aquí aparecerán los que tengan el costo o el cronograma fuera del plan, estén en pausa o no tengan mediciones desde Ejecución.
                    </x-ui.estado-vacio>
                </x-slot:vacio>
            </x-ui.tabla>
        </section>

        <div @class(['grid gap-bloque', 'lg:grid-cols-2' => $esSuperadmin])>
            <section aria-labelledby="titulo-fases" class="flex min-w-0 flex-col gap-4">
                <h2 id="titulo-fases" class="text-titulo-seccion font-semibold text-texto">Proyectos por fase</h2>
                @include('cmi.partes.grafica', ['tabla' => 'por-fase'])
                <x-ui.tabla id="por-fase" titulo="Proyectos abiertos en cada fase, en el orden del ciclo de vida">
                    <x-slot:cabecera>
                        <th scope="col">Fase</th>
                        <th scope="col">Proyectos</th>
                    </x-slot:cabecera>
                    @foreach ($resumen->porFase as $fase => $cuantos)
                        <tr>
                            <th scope="row">{{ App\Models\Enums\Fase::from($fase)->etiqueta() }}</th>
                            <td data-valor>{{ $cuantos }}</td>
                        </tr>
                    @endforeach
                </x-ui.tabla>
            </section>

            @if ($esSuperadmin && $resumen->porGerente !== [])
                <section aria-labelledby="titulo-gerentes" class="flex min-w-0 flex-col gap-4">
                    <h2 id="titulo-gerentes" class="text-titulo-seccion font-semibold text-texto">Proyectos por gerente</h2>
                    @include('cmi.partes.grafica', ['tabla' => 'por-gerente'])
                    <x-ui.tabla id="por-gerente" titulo="Proyectos abiertos de cada gerente y su salud, por nombre">
                        <x-slot:cabecera>
                            <th scope="col">Gerente</th>
                            <th scope="col">Proyectos</th>
                            <th scope="col">En verde</th>
                            <th scope="col">En amarillo</th>
                            <th scope="col">En rojo</th>
                        </x-slot:cabecera>
                        @foreach ($resumen->porGerente as $gerente)
                            <tr>
                                <th scope="row">{{ $gerente['nombre'] }}</th>
                                <td data-valor>{{ $gerente['total'] }}</td>
                                <td>{{ $gerente['verde'] }}</td>
                                <td>{{ $gerente['amarillo'] }}</td>
                                <td>{{ $gerente['rojo'] }}</td>
                            </tr>
                        @endforeach
                    </x-ui.tabla>
                </section>
            @endif
        </div>

        <section aria-labelledby="titulo-todos" class="flex flex-col gap-4">
            <h2 id="titulo-todos" class="text-titulo-seccion font-semibold text-texto">Ranking de salud</h2>
            <x-ui.tabla id="todos" :titulo="$pagina->total().' '.($pagina->total() === 1 ? 'proyecto' : 'proyectos').', de peor a mejor salud; los cerrados, al final'">
                <x-slot:cabecera>
                    <th scope="col">Puesto</th>
                    <th scope="col">Proyecto</th>
                    <th scope="col">Fase</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Días en la fase</th>
                    <th scope="col">Entregables obligatorios</th>
                    <th scope="col">CPI</th>
                    <th scope="col">SPI</th>
                    <th scope="col">Salud</th>
                </x-slot:cabecera>
                @foreach ($pagina as $ficha)
                    <tr>
                        <td>{{ $resumen->puesto($ficha) ?? 'Cerrado' }}</td>
                        <th scope="row"><x-ui.enlace :href="route('cmi.proyecto', $ficha->proyecto)">{{ $ficha->proyecto->descripcionCorta() }}</x-ui.enlace></th>
                        <td>{{ $ficha->proyecto->fase->etiqueta() }}</td>
                        <td><x-ui.insignia :tipo="$ficha->proyecto->estado->tipoInsignia()">{{ $ficha->proyecto->estado->etiqueta() }}</x-ui.insignia></td>
                        <td>{{ $ficha->dias ?? 'No aplica' }}</td>
                        <td>
                            @isset($obligatorios[$ficha->proyecto->id])
                                {{ $obligatorios[$ficha->proyecto->id]['completos'] }} de {{ $obligatorios[$ficha->proyecto->id]['total'] }}<span class="sr-only"> completos</span>
                            @else
                                No aplica
                            @endisset
                        </td>
                        <td>{{ App\Services\Cmi\FormatoIndicador::texto(App\Models\Enums\UnidadIndicador::Indice, $ficha->desempeno->cpi) }}</td>
                        <td>{{ App\Services\Cmi\FormatoIndicador::texto(App\Models\Enums\UnidadIndicador::Indice, $ficha->desempeno->spi) }}</td>
                        <td><x-ui.semaforo :estado="$ficha->salud->semaforo->value">{{ $ficha->salud->explicacion }}</x-ui.semaforo></td>
                    </tr>
                @endforeach
            </x-ui.tabla>
            <x-ui.paginacion :paginador="$pagina" />
        </section>
    @endif
@endsection
