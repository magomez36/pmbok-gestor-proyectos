{{--
    Registro de la aprobación del sponsor (spec 004, historia 2; FR-005; research D-01).
    Quién aprueba y su rol son el sponsor del acta: se muestran, no se piden.
--}}
@extends('layouts.app')

@section('titulo', 'Registrar la aprobación del acta · '.$proyecto->codigo)

@section('progreso-ciclo')
    @include('portafolio.partes.progreso-ciclo', ['proyecto' => $proyecto])
@endsection

@section('contenido')
    <x-ui.encabezado-pagina titulo="Registrar la aprobación del acta" id="titulo-formulario"
        descripcion="Registra la aprobación que el sponsor dio al acta, por ejemplo en un comité. Completa el entregable del acta de la fase de Inicio."
        :migas="[['Portafolio', route('proyectos.index')], [$proyecto->descripcionCorta(), route('proyectos.show', $proyecto)], ['Acta de constitución', route('inicio.acta.show', $proyecto)], ['Registrar la aprobación']]" />

    <x-formulario.resumen-errores />

    <x-ui.tarjeta titulo="Quién aprueba" id="titulo-aprobador">
        <x-ui.datos>
            <dt>Sponsor</dt>
            <dd>{{ $acta->patrocinador['nombre'] }}</dd>
            <dt>Rol (cargo del sponsor)</dt>
            <dd>{{ $acta->patrocinador['cargo'] }}</dd>
        </x-ui.datos>
        <p class="text-texto-secundario">Si aprobó otra persona, corrige antes el sponsor del acta.</p>
    </x-ui.tarjeta>

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('inicio.acta.aprobacion.store', $proyecto)" titulo="titulo-formulario">
            <x-formulario.fecha name="fecha_aprobacion" label="Fecha de la aprobación" :max="App\Support\Fechas::ahora()->toDateString()"
                ayuda="El día en que el sponsor aprobó el acta. No puede ser posterior a hoy." requerido />
            <x-formulario.area-texto name="comentario" label="Comentario" maxlength="1000" filas="4"
                ayuda="Dónde y en qué condiciones se aprobó; hasta 1000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>Registrar la aprobación</x-formulario.boton>
                <x-ui.enlace :href="route('inicio.acta.show', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
