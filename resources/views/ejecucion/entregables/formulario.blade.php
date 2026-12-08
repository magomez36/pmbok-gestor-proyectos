{{-- Alta y edición de un entregable al cliente (spec 007, historia 5; FR-018; contracts/rutas-http.md → entregables). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => $entregable ? 'Editar el entregable' : 'Añadir un entregable al cliente',
    'descripcion' => 'Después se presenta al cliente desde la lista de entregables.',
    'migas' => [['Entregables al cliente', route('ejecucion.entregables.index', $proyecto)]],
])

@section('ejecucion')
    @if ($entregable?->estado === App\Models\Enums\EstadoEntregableProducto::Rechazado)
        @php($ultima = collect($entregable->presentaciones)->last())
        <x-ui.alerta tipo="advertencia" titulo="Rechazado por el cliente">
            <p>{{ $ultima['decidido_por'] ?? 'El cliente' }}: «{{ $ultima['motivo'] ?? '' }}». Corrígelo y preséntalo de nuevo.</p>
        </x-ui.alerta>
    @endif

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$entregable ? route('ejecucion.entregables.update', [$proyecto, $entregable->id]) : route('ejecucion.entregables.store', $proyecto)"
            :metodo="$entregable ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.campo name="nombre" label="Nombre" maxlength="150" autocomplete="off" requerido :value="$entregable?->nombre" />
            <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="2000" filas="3" :value="$entregable?->descripcion" />
            <x-formulario.seleccion name="elemento_alcance_id" label="Elemento del alcance" vacia="Ninguno" :opciones="$elementos" :value="$entregable?->elemento_alcance_id" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $entregable ? 'Guardar los cambios' : 'Añadir el entregable' }}</x-formulario.boton>
                <x-ui.enlace :href="route('ejecucion.entregables.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($entregable)
        @include('planificacion.partes.eliminar', [
            'accion' => route('ejecucion.entregables.destroy', [$proyecto, $entregable->id]),
            'titulo' => '¿Eliminar el entregable «'.$entregable->nombre.'»?',
            'confirmar' => 'Sí, eliminar el entregable',
            'consecuencias' => 'Dejará de aparecer en la lista de entregables al cliente. Sus datos quedan en la bitácora.',
            'impedimento' => $impedimentoEliminar,
            'id' => 'eliminar-entregable',
        ])
    @endif
@endsection
