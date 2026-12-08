{{-- Ficha de un interesado (spec 004, historias 3 y 4; contracts/rutas-http.md → inicio.interesados.show). --}}
@extends('layouts.app')

@use('App\Services\Inicio\CuadranteInteresado')

@php
    $gestiona = Gate::allows('proyecto.gestionar', $proyecto) && $impedimento === null;
    $cuadrante = CuadranteInteresado::deNiveles($interesado->poder, $interesado->interes);
@endphp

@section('titulo', $interesado->nombre.' · Interesados · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$interesado->nombre" :descripcion="$interesado->cargo.' · '.$interesado->organizacion"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Interesados', route('inicio.interesados.index', $proyecto)], [$interesado->nombre]]">
        @if ($gestiona)
            <x-slot:acciones>
                <x-formulario.boton variante="secundario" :href="route('inicio.interesados.edit', [$proyecto, $interesado->id])">Editar el interesado</x-formulario.boton>
                <x-formulario.boton variante="secundario" :href="route('inicio.interesados.confirmar-eliminacion', [$proyecto, $interesado->id])">Eliminar el interesado…</x-formulario.boton>
            </x-slot:acciones>
        @endif
    </x-ui.encabezado-pagina>

    <x-formulario.resumen-errores />
    <x-formulario.error id="campo-interesado" :mensaje="$errors->first('interesado')" />

    @if ($impedimento !== null)
        <x-ui.alerta titulo="Solo lectura">{{ $impedimento }}</x-ui.alerta>
    @endif

    <x-ui.tarjeta titulo="Datos del interesado" id="titulo-datos">
        <x-ui.datos>
            <dt>Rol o cargo</dt>
            <dd>{{ $interesado->cargo }}</dd>
            <dt>Organización</dt>
            <dd>{{ $interesado->organizacion }}</dd>
            <dt>Correo</dt>
            <dd>{{ $interesado->correo ?? 'Sin correo.' }}</dd>
            <dt>Tipo</dt>
            <dd>{{ $interesado->es_interno ? 'Interno' : 'Externo' }}</dd>
            <dt>¿Es el sponsor?</dt>
            <dd>{{ $interesado->es_patrocinador ? 'Sí' : 'No' }}</dd>
        </x-ui.datos>
    </x-ui.tarjeta>

    <x-ui.tarjeta titulo="Poder, interés y estrategia" id="titulo-estrategia">
        <x-ui.datos>
            <dt>Poder</dt>
            <dd>{{ $interesado->poder }} de 5</dd>
            <dt>Interés</dt>
            <dd>{{ $interesado->interes }} de 5</dd>
            <dt>Cuadrante</dt>
            <dd>{{ $cuadrante->etiqueta() }} ({{ mb_strtolower($cuadrante->ejes()) }})</dd>
            <dt>Estrategia recomendada</dt>
            <dd>{{ $cuadrante->estrategiaRecomendada() }}</dd>
            <dt>Estrategia de involucramiento</dt>
            <dd class="whitespace-pre-line">{{ $interesado->estrategia }}</dd>
        </x-ui.datos>
    </x-ui.tarjeta>

    <p><x-ui.enlace :href="route('inicio.interesados.index', $proyecto)">Volver a los interesados y la matriz</x-ui.enlace></p>
@endsection
