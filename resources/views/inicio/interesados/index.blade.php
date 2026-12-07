{{--
    Registro de interesados y matriz de poder e interés (spec 004, historias 3 y 4; contracts/rutas-http.md →
    inicio.interesados.index). La tabla es la alternativa tabular de la matriz, con la columna "Cuadrante".
--}}
@extends('layouts.app')

@use('App\Services\Inicio\CuadranteInteresado')

@php
    $gestiona = Gate::allows('proyecto.gestionar', $proyecto) && $impedimento === null;
@endphp

@section('titulo', 'Interesados · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Interesados"
        :descripcion="'Personas y grupos que influyen en '.$proyecto->nombre.' o se ven afectados por él, con su poder, su interés y cómo involucrarlos.'"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Interesados']]">
        @if ($gestiona)
            <x-slot:acciones>
                <x-formulario.boton :href="route('inicio.interesados.create', $proyecto)">Registrar interesado</x-formulario.boton>
            </x-slot:acciones>
        @endif
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />
    <x-formulario.error id="campo-interesado" :mensaje="$errors->first('interesado')" />

    @include('inicio.partes.navegacion', ['proyecto' => $proyecto, 'actual' => 'interesados'])

    @if ($impedimento !== null)
        <x-ui.alerta titulo="Solo lectura">{{ $impedimento }}</x-ui.alerta>
    @endif

    @if ($total === 0)
        <x-ui.estado-vacio titulo="Todavía no hay interesados registrados.">
            Registra a las personas y grupos que influyen en el proyecto o se ven afectados por él, empezando por el sponsor.
            Con el primer interesado se completa uno de los dos entregables obligatorios de Inicio.
            @if ($gestiona)
                <x-slot:acciones>
                    <x-formulario.boton :href="route('inicio.interesados.create', $proyecto)">Registrar interesado</x-formulario.boton>
                </x-slot:acciones>
            @endif
        </x-ui.estado-vacio>
    @else
        @unless ($hayPatrocinador)
            <x-ui.alerta titulo="Falta el sponsor en el registro">
                Ningún interesado está marcado como sponsor. Si el sponsor del acta no está registrado, regístralo para incluirlo en la matriz.
            </x-ui.alerta>
        @endunless

        @include('inicio.interesados._matriz', ['matriz' => $matriz, 'proyecto' => $proyecto])

        <section aria-labelledby="titulo-registro" class="flex flex-col gap-bloque">
            <h2 id="titulo-registro" class="text-titulo-seccion font-semibold text-texto">Registro de interesados</h2>
            <x-ui.tabla id="registro-interesados" :titulo="($total === 1 ? '1 interesado' : $total.' interesados').', por nombre'">
                <x-slot:cabecera>
                    <th scope="col">Nombre</th>
                    <th scope="col">Rol o cargo</th>
                    <th scope="col">Organización</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Poder</th>
                    <th scope="col">Interés</th>
                    <th scope="col">Cuadrante</th>
                </x-slot:cabecera>
                @foreach ($interesados as $interesado)
                    <tr>
                        <th scope="row">
                            <x-ui.enlace :href="route('inicio.interesados.show', [$proyecto, $interesado->id])">{{ $interesado->nombre }}</x-ui.enlace>
                            @if ($interesado->es_patrocinador)
                                <x-ui.insignia tipo="primario">Sponsor</x-ui.insignia>
                            @endif
                        </th>
                        <td>{{ $interesado->cargo }}</td>
                        <td>{{ $interesado->organizacion }}</td>
                        <td>{{ $interesado->es_interno ? 'Interno' : 'Externo' }}</td>
                        <td>{{ $interesado->poder }}</td>
                        <td>{{ $interesado->interes }}</td>
                        <td>{{ CuadranteInteresado::deNiveles($interesado->poder, $interesado->interes)->etiqueta() }}</td>
                    </tr>
                @endforeach
            </x-ui.tabla>
            <x-ui.paginacion :paginador="$interesados" etiqueta="Páginas del registro de interesados" />
        </section>
    @endif
@endsection
