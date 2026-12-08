{{-- Registro y edición de un costo real (spec 007, historia 3; FR-013; contracts/rutas-http.md → costos). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => $costo ? 'Editar el costo' : 'Registrar un costo real',
    'descripcion' => 'Gastos que no son horas del equipo. Cuentan en el costo real (AC) del valor ganado.',
    'migas' => [['Horas y costos', route('ejecucion.trabajo.index', $proyecto)]],
])

@section('ejecucion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$costo ? route('ejecucion.costos.update', [$proyecto, $costo->id]) : route('ejecucion.costos.store', $proyecto)"
            :metodo="$costo ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.fecha name="fecha" label="Fecha" requerido ayuda="No puede ser posterior a hoy." :value="$costo?->fecha ?? App\Services\Ejecucion\Hoy::texto()" />
            <x-formulario.campo name="concepto" label="Concepto" maxlength="500" autocomplete="off" requerido :value="$costo?->concepto" />
            <x-formulario.seleccion name="tipo" label="Tipo de costo" vacia="Elige un tipo" requerido :opciones="$tipos" :value="$costo?->tipo" />
            <x-formulario.campo name="monto" label="Importe (USD)" inputmode="decimal" requerido ayuda="Mayor que cero, con coma decimal; por ejemplo 1.500,00."
                :value="$costo ? App\Services\Planificacion\Importe::desdeCentavos($costo->monto_centavos) : null" />
            <x-formulario.seleccion name="tarea_id" label="Tarea" vacia="Sin tarea" :opciones="$tareas" :value="$costo?->tarea_id" />
            <x-formulario.seleccion name="partida_id" label="Partida del presupuesto" vacia="Sin partida" :opciones="$partidas" :value="$costo?->partida_id" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $costo ? 'Guardar los cambios' : 'Registrar el costo' }}</x-formulario.boton>
                <x-ui.enlace :href="route('ejecucion.trabajo.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($costo)
        @include('planificacion.partes.eliminar', [
            'accion' => route('ejecucion.costos.destroy', [$proyecto, $costo->id]),
            'titulo' => '¿Eliminar el costo «'.$costo->concepto.'»?',
            'confirmar' => 'Sí, eliminar el costo',
            'consecuencias' => 'Dejará de contar en el costo real del proyecto. Sus datos quedan en la bitácora.',
            'impedimento' => null,
            'id' => 'eliminar-costo',
        ])
    @endif
@endsection
