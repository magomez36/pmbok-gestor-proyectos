{{-- Cumplimiento de un hito (spec 007, historia 2; FR-009; contracts/rutas-http.md → hitos). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Cumplimiento del hito «'.$hito->nombre.'»',
    'descripcion' => 'Un hito cumplido cuenta con avance 100 % en el valor ganado y en los hitos cumplidos de Seguimiento y control.',
    'migas' => [['Avance e hitos', route('ejecucion.hitos.index', $proyecto)]],
])

@section('ejecucion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-ui.datos>
            <dt>Fecha planificada</dt>
            <dd>@include('ejecucion.partes.dia', ['dia' => $hito->fin_planificado])</dd>
        </x-ui.datos>
        <x-formulario.formulario :action="route('ejecucion.hitos.update', [$proyecto, $hito->id])" metodo="PUT" titulo="titulo-pagina">
            <x-formulario.opciones name="cumplido" legend="¿Se cumplió el hito?" requerido :value="$hito->hito_cumplido_en ? 'si' : 'no'" :opciones="[
                'si' => ['Sí', 'Indica la fecha en que se cumplió (no posterior a hoy).'],
                'no' => ['No', 'El hito sigue pendiente.'],
            ]" />
            <x-formulario.fecha name="fecha" label="Fecha de cumplimiento" ayuda="Obligatoria si se cumplió." :value="$hito->hito_cumplido_en" />
            <x-formulario.acciones>
                <x-formulario.boton>Guardar el cumplimiento</x-formulario.boton>
                <x-ui.enlace :href="route('ejecucion.hitos.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
