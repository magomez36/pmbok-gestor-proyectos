{{-- Portafolio de proyectos (spec 003; contracts/rutas-http.md → "Portafolio"): el Superadmin ve todos y un gerente solo los suyos (FR-005, FR-008). --}}
@extends('layouts.app')

@php($esSuperadmin = auth()->user()->esSuperadmin())

@section('titulo', $esSuperadmin ? 'Portafolio' : 'Mis proyectos')

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$esSuperadmin ? 'Portafolio' : 'Mis proyectos'"
        :descripcion="$esSuperadmin ? 'Todos los proyectos de la organización, su gerente, su fase y su estado.' : 'Los proyectos que tienes asignados, su fase y su estado.'">
        @can('create', App\Models\Proyecto::class)
            <x-slot:acciones>
                <x-formulario.boton :href="route('proyectos.create')">Nuevo proyecto</x-formulario.boton>
            </x-slot:acciones>
        @endcan
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />

    <x-ui.barra-filtros :action="route('proyectos.index')" :etiqueta="$esSuperadmin ? 'Filtrar el portafolio' : 'Filtrar mis proyectos'" :activos="$hayFiltros">
        <x-formulario.campo name="buscar" type="search" label="Buscar por código o nombre" :value="$filtros['buscar'] ?? ''" maxlength="100" autocomplete="off" spellcheck="false" />
        <x-formulario.seleccion name="fase" label="Fase" vacia="Todas" :value="$filtros['fase'] ?? null" :opciones="$fases" />
        @if ($esSuperadmin)
            <x-formulario.seleccion name="gerente" label="Gerente" vacia="Todos" :value="$filtros['gerente'] ?? null" :opciones="$gerentes" />
        @endif
        <x-formulario.seleccion name="estado" label="Estado" vacia="Todos" :value="$filtros['estado'] ?? null" :opciones="$estados" />
    </x-ui.barra-filtros>

    <x-ui.tabla id="proyectos" :vacia="$proyectos->isEmpty()"
        :titulo="$proyectos->total().' '.($proyectos->total() === 1 ? 'proyecto' : 'proyectos').($hayFiltros ? ' con los filtros aplicados' : '').', ordenados por nombre'">
        <x-slot:cabecera>
            <th scope="col">Código</th>
            <th scope="col">Nombre</th>
            <th scope="col">Gerente</th>
            <th scope="col">Fase</th>
            <th scope="col">Estado</th>
            <th scope="col">Días en la fase</th>
            <th scope="col">Entregables obligatorios</th>
        </x-slot:cabecera>

        @foreach ($proyectos as $proyecto)
            <tr>
                <th scope="row">{{ $proyecto->codigo }}</th>
                <td><x-ui.enlace :href="route('proyectos.show', $proyecto)">{{ $proyecto->nombre }}</x-ui.enlace></td>
                <td>{{ $proyecto->gerente?->name ?? 'Sin gerente' }}</td>
                <td><x-ui.insignia tipo="primario">{{ $proyecto->fase->etiqueta() }}</x-ui.insignia></td>
                <td><x-ui.insignia :tipo="$proyecto->estado->tipoInsignia()">{{ $proyecto->estado->etiqueta() }}</x-ui.insignia></td>
                @php($dias = App\Services\Portafolio\ResumenPortafolio::diasEnFase($proyecto))
                <td>{{ $dias === null ? 'No aplica' : $dias.' '.($dias === 1 ? 'día' : 'días') }}</td>
                <td>
                    @isset($obligatorios[$proyecto->id])
                        {{ $obligatorios[$proyecto->id]['completos'] }} de {{ $obligatorios[$proyecto->id]['total'] }}<span class="sr-only"> completos</span>
                    @else
                        No aplica
                    @endisset
                </td>
            </tr>
        @endforeach

        <x-slot:vacio>
            @if ($hayFiltros)
                <x-ui.estado-vacio titulo="Ningún proyecto coincide con los filtros.">
                    Prueba con otra búsqueda o quita algún filtro.
                    <x-slot:acciones><x-formulario.boton variante="secundario" :href="route('proyectos.index')">Quitar filtros</x-formulario.boton></x-slot:acciones>
                </x-ui.estado-vacio>
            @elseif ($esSuperadmin)
                <x-ui.estado-vacio titulo="Todavía no hay proyectos.">
                    Crea el primer proyecto y asígnale un gerente: empezará en la fase Inicio.
                    <x-slot:acciones><x-formulario.boton :href="route('proyectos.create')">Nuevo proyecto</x-formulario.boton></x-slot:acciones>
                </x-ui.estado-vacio>
            @else
                <x-ui.estado-vacio titulo="Todavía no tienes proyectos asignados.">
                    Cuando el Superadmin te asigne un proyecto, aparecerá aquí.
                </x-ui.estado-vacio>
            @endif
        </x-slot:vacio>
    </x-ui.tabla>

    <x-ui.paginacion :paginador="$proyectos" />
@endsection
