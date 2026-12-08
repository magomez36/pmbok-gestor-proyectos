{{-- Alta o edición de una solicitud de cambio (spec 008, FR-006). $solicitud: la que se edita, o null en el alta. --}}
@extends('control.partes.pagina', [
    'titulo' => $solicitud ? 'Editar '.$solicitud->codigo : 'Registrar una solicitud de cambio',
    'descripcion' => 'Qué se pide y por qué. El impacto se analiza en el paso siguiente.',
    'migas' => [['Solicitudes de cambio', route('control.cambios.index', $proyecto)]],
])

@section('control')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$solicitud ? route('control.cambios.update', [$proyecto, $solicitud->id]) : route('control.cambios.store', $proyecto)"
            :metodo="$solicitud ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.campo name="titulo" label="Título" maxlength="150" autocomplete="off" :value="$solicitud?->titulo" requerido />
            <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="2000" :value="$solicitud?->descripcion" ayuda="Qué hay que cambiar y quién lo pide. Hasta 2000 caracteres." requerido />
            <x-formulario.area-texto name="justificacion" label="Justificación" maxlength="2000" :value="$solicitud?->justificacion" ayuda="Por qué hace falta y qué pasa si no se hace. Hasta 2000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $solicitud ? 'Guardar los cambios' : 'Registrar la solicitud' }}</x-formulario.boton>
                <x-ui.enlace :href="$solicitud ? route('control.cambios.show', [$proyecto, $solicitud->id]) : route('control.cambios.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
