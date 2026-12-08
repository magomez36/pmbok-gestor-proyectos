{{-- Alta y edición de una tarea (spec 007, historia 1; FR-004, FR-007, FR-010; contracts/rutas-http.md → tareas). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => $tarea ? 'Editar la tarea' : 'Crear una tarea',
    'descripcion' => 'Al salir de Por hacer se guarda la fecha real de inicio; al pasar a Hecha, el avance es 100 % y se guarda la fecha real de fin.',
    'migas' => [['Tablero de tareas', route('ejecucion.tareas.index', $proyecto)]],
])

@php
    use App\Models\Enums\EstadoTarea;
    $estados = collect(EstadoTarea::cases())->mapWithKeys(fn ($estado) => [$estado->value => $estado->etiqueta()])->all();
@endphp

@section('ejecucion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$tarea ? route('ejecucion.tareas.update', [$proyecto, $tarea->id]) : route('ejecucion.tareas.store', $proyecto)"
            :metodo="$tarea ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.campo name="titulo" label="Título" maxlength="150" autocomplete="off" requerido :value="$tarea?->titulo" />
            <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="2000" filas="3" :value="$tarea?->descripcion" />
            <x-formulario.seleccion name="actividad_id" label="Actividad del cronograma" vacia="Sin actividad (trabajo no planificado)" :opciones="$actividades" :value="$tarea?->actividad_id"
                ayuda="Su avance cuenta en el de la actividad. Los hitos se marcan en la pantalla de hitos." />
            <x-formulario.seleccion name="elemento_alcance_id" label="Elemento del alcance" vacia="El de la actividad" :opciones="$elementos" :value="$tarea?->elemento_alcance_id" />
            <x-formulario.seleccion name="responsable_miembro_id" label="Responsable" vacia="Sin responsable" :opciones="$miembros" :value="$tarea?->responsable_miembro_id"
                ayuda="Para completar el entregable de tareas, todas necesitan un responsable." />
            <x-formulario.fecha name="inicio_planificado" label="Inicio planificado" :value="$tarea?->inicio_planificado" />
            <x-formulario.fecha name="fin_planificado" label="Fin planificado" :value="$tarea?->fin_planificado" />
            <x-formulario.seleccion name="estado" label="Estado" requerido :opciones="$estados" :value="$tarea?->estado ?? EstadoTarea::PorHacer" />
            <x-formulario.campo name="porcentaje_avance" label="Avance (%)" inputmode="numeric" requerido ayuda="Un número entero de 0 a 100."
                :value="$tarea?->porcentaje_avance ?? 0" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $tarea ? 'Guardar los cambios de la tarea' : 'Crear la tarea' }}</x-formulario.boton>
                <x-ui.enlace :href="route('ejecucion.tareas.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($tarea)
        @include('planificacion.partes.eliminar', [
            'accion' => route('ejecucion.tareas.destroy', [$proyecto, $tarea->id]),
            'titulo' => '¿Eliminar la tarea «'.$tarea->titulo.'»?',
            'confirmar' => 'Sí, eliminar la tarea',
            'consecuencias' => 'Dejará de aparecer en el tablero y el avance de su actividad se recalculará. Sus datos quedan en la bitácora.',
            'impedimento' => $impedimentoEliminar,
            'id' => 'eliminar-tarea',
        ])
    @endif
@endsection
