{{-- Rechazo de una solicitud de cambio (spec 008, FR-008). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Rechazar '.$solicitud->codigo,
    'descripcion' => $solicitud->titulo.'. Las líneas base no cambiarán y la decisión no se puede deshacer.',
    'migas' => [['Solicitudes de cambio', route('control.cambios.index', $proyecto)], [$solicitud->codigo, route('control.cambios.show', [$proyecto, $solicitud->id])]],
])

@section('control')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('control.cambios.rechazar.store', [$proyecto, $solicitud->id])" titulo="titulo-pagina">
            <x-formulario.area-texto name="comentario" label="Motivo del rechazo" maxlength="1000" filas="4" ayuda="Quién lo decidió y por qué. Quedará en la solicitud y en la bitácora. Hasta 1000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton variante="peligro">Registrar el rechazo</x-formulario.boton>
                <x-ui.enlace :href="route('control.cambios.show', [$proyecto, $solicitud->id])">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
