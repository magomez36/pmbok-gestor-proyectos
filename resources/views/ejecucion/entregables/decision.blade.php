{{-- Decisión del cliente sobre un entregable presentado (spec 007, historia 5; FR-019, FR-020). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Decisión del cliente sobre «'.$entregable->nombre.'»',
    'descripcion' => 'Un rechazo devuelve el entregable a trabajo con su motivo; la aceptación es definitiva.',
    'migas' => [['Entregables al cliente', route('ejecucion.entregables.index', $proyecto)]],
])

@section('ejecucion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-ui.datos>
            <dt>Presentado</dt>
            <dd><x-ui.fecha :valor="Carbon\CarbonImmutable::parse(collect($entregable->presentaciones)->last()['presentado_en'])" /></dd>
            <dt>Presentaciones</dt>
            <dd>{{ count($entregable->presentaciones) }}</dd>
        </x-ui.datos>
        <x-formulario.formulario :action="route('ejecucion.entregables.decision.store', [$proyecto, $entregable->id])" titulo="titulo-pagina">
            <x-formulario.opciones name="resultado" legend="Decisión del cliente" requerido :opciones="[
                'aceptado' => ['Aceptado', 'El cliente lo da por bueno. Es definitivo.'],
                'rechazado' => ['Rechazado', 'Vuelve a trabajo; escribe el motivo.'],
            ]" />
            <x-formulario.campo name="decidido_por" label="Quién decide por parte del cliente" maxlength="150" autocomplete="name" requerido />
            <x-formulario.area-texto name="motivo" label="Motivo del rechazo" maxlength="1000" filas="3" ayuda="Obligatorio si se rechaza." />
            <x-formulario.acciones>
                <x-formulario.boton>Registrar la decisión</x-formulario.boton>
                <x-ui.enlace :href="route('ejecucion.entregables.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
