{{--
    Paso a la fase siguiente con la aprobación registrada (spec 003, FR-016, FR-017; contracts/rutas-http.md → "Paso de fase").
    En la fase de Cierre el formulario se revisa antes (GET con revisar=1) y se confirma con x-ui.confirmacion (research D-28).
--}}
@extends('layouts.app')

@php($titulo = $esCierre ? 'Cerrar el proyecto' : 'Pasar a '.$proyecto->fase->siguiente()->etiqueta())

@section('titulo', $titulo.' · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$titulo" id="titulo-formulario"
        :descripcion="$esCierre
            ? 'Registra la aprobación del cierre de '.$proyecto->nombre.'. Antes de cerrarlo te pediremos que lo confirmes.'
            : 'Registra la aprobación con la que '.$proyecto->nombre.' deja la fase '.$proyecto->fase->etiqueta().'.'"
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], [$titulo]]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta :titulo="'Entregables obligatorios de '.$proyecto->fase->etiqueta()" id="titulo-entregables">
        @php($obligatorios = array_filter($estado->entregables, fn ($e) => $e->definicion->obligatorio))
        @if ($obligatorios === [])
            <p>Esta fase no tiene entregables obligatorios.</p>
        @else
            <ul class="flex flex-col gap-2">
                @foreach ($obligatorios as $entregable)
                    <li class="flex flex-wrap items-center gap-2">
                        <x-ui.insignia tipo="exito">Completo</x-ui.insignia>
                        <span>{{ $entregable->definicion->nombre }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.tarjeta>

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :metodo="$esCierre ? 'GET' : 'POST'" titulo="titulo-formulario"
            :action="$esCierre ? route('proyectos.fase.avanzar.formulario', $proyecto) : route('proyectos.fase.avanzar', $proyecto)">
            <input type="hidden" name="fase" value="{{ $proyecto->fase->value }}">
            @if ($esCierre)
                <input type="hidden" name="revisar" value="1">
            @endif
            <x-formulario.fecha name="fecha_aprobacion" label="Fecha de la aprobación" :max="App\Support\Fechas::ahora()->toDateString()"
                ayuda="El día en que se aprobó. No puede ser posterior a hoy." requerido />
            <x-formulario.campo name="aprobado_por" label="Quién aprobó" maxlength="150" autocomplete="off"
                ayuda="Nombre de la persona o del órgano que dio la aprobación, por ejemplo Rosa Vega o el comité de dirección." requerido />
            <x-formulario.campo name="rol_aprobador" label="Rol de quien aprobó" maxlength="150" autocomplete="off"
                ayuda="Por ejemplo: Sponsor, Comité de dirección." requerido />
            <x-formulario.area-texto name="comentario" label="Comentario" maxlength="1000" filas="4"
                ayuda="Qué se aprobó y con qué condiciones; hasta 1000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $esCierre ? 'Revisar el cierre' : 'Registrar el paso a '.$proyecto->fase->siguiente()->etiqueta() }}</x-formulario.boton>
                <x-ui.enlace :href="route('proyectos.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
