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

    <x-ui.tabla id="proyectos" :vacia="$proyectos->isEmpty()"
        :titulo="$proyectos->total().' '.($proyectos->total() === 1 ? 'proyecto' : 'proyectos').', ordenados por nombre'">
        <x-slot:cabecera>
            <th scope="col">Código</th>
            <th scope="col">Nombre</th>
            <th scope="col">Gerente</th>
            <th scope="col">Fase</th>
            <th scope="col">Estado</th>
        </x-slot:cabecera>

        @foreach ($proyectos as $proyecto)
            <tr>
                <th scope="row">{{ $proyecto->codigo }}</th>
                <td><x-ui.enlace :href="route('proyectos.show', $proyecto)">{{ $proyecto->nombre }}</x-ui.enlace></td>
                <td>{{ $proyecto->gerente?->name ?? 'Sin gerente' }}</td>
                <td><x-ui.insignia tipo="primario">{{ $proyecto->fase->etiqueta() }}</x-ui.insignia></td>
                <td><x-ui.insignia :tipo="$proyecto->estado->tipoInsignia()">{{ $proyecto->estado->etiqueta() }}</x-ui.insignia></td>
            </tr>
        @endforeach

        <x-slot:vacio>
            @if ($esSuperadmin)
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
