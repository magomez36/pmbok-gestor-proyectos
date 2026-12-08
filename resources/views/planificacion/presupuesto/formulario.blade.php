{{-- Alta y edición de una partida del presupuesto (spec 006, historia 4; FR-016; contracts/rutas-http.md → presupuesto). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => $partida ? 'Editar la partida '.$partida->descripcion : 'Registrar una partida',
    'descripcion' => 'Los importes se guardan en dólares con dos decimales. Los cambios quedan en la bitácora.',
    'migas' => [['Presupuesto', route('planificacion.presupuesto.index', $proyecto)]],
])

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$partida ? route('planificacion.presupuesto.update', [$proyecto, $partida->id]) : route('planificacion.presupuesto.store', $proyecto)"
            :metodo="$partida ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.seleccion name="categoria" label="Categoría" vacia="Elige una categoría" requerido :opciones="$categorias" :value="$partida?->categoria" />
            <x-formulario.campo name="descripcion" label="Descripción" maxlength="500" autocomplete="off" requerido :value="$partida?->descripcion" />
            <x-formulario.campo name="monto" label="Importe (USD)" inputmode="decimal" requerido ayuda="Usa coma para los decimales: 45000,50."
                :value="$partida ? App\Services\Planificacion\Importe::desdeCentavos($partida->monto_centavos) : null" />
            <x-formulario.seleccion name="actividad_id" label="Actividad" vacia="Sin actividad" :opciones="$actividades" :value="$partida?->actividad_id"
                ayuda="Opcional: la actividad del cronograma que consume esta partida." />
            <x-formulario.opciones name="es_reserva" legend="¿Es reserva de contingencia?" requerido :value="$partida ? ($partida->es_reserva ? 'si' : 'no') : 'no'" :opciones="[
                'no' => ['No', 'Forma parte del presupuesto hasta la conclusión (BAC).'],
                'si' => ['Sí', 'Reserva para los riesgos identificados; no cuenta en el BAC.'],
            ]" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $partida ? 'Guardar los cambios de la partida' : 'Registrar la partida' }}</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.presupuesto.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($partida)
        @include('planificacion.partes.eliminar', [
            'accion' => route('planificacion.presupuesto.destroy', [$proyecto, $partida->id]),
            'titulo' => '¿Eliminar la partida '.$partida->descripcion.'?',
            'confirmar' => 'Sí, eliminar la partida',
            'consecuencias' => 'Dejará de contar en el presupuesto. Sus datos quedan en la bitácora.',
            'impedimento' => null,
            'id' => 'eliminar-partida',
        ])
    @endif
@endsection
