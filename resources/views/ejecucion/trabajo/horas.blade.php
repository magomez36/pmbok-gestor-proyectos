{{-- Registro y edición de horas (spec 007, historia 3; FR-011, FR-012; contracts/rutas-http.md → horas). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => $registro ? 'Editar las horas' : 'Registrar horas',
    'descripcion' => 'El costo se calcula con la tarifa por hora del miembro al guardar. Un miembro no puede sumar más de 24 horas en un día.',
    'migas' => [['Horas y costos', route('ejecucion.trabajo.index', $proyecto)]],
])

@section('ejecucion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$registro ? route('ejecucion.horas.update', [$proyecto, $registro->id]) : route('ejecucion.horas.store', $proyecto)"
            :metodo="$registro ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.seleccion name="tarea_id" label="Tarea" vacia="Elige una tarea" requerido :opciones="$tareas" :value="$registro?->tarea_id" />
            <x-formulario.seleccion name="miembro_id" label="Miembro del equipo" vacia="Elige un miembro" requerido :opciones="$miembros" :value="$registro?->miembro_id"
                ayuda="Tiene que estar en el equipo en esa fecha." />
            <x-formulario.fecha name="fecha" label="Fecha" requerido ayuda="No puede ser posterior a hoy." :value="$registro?->fecha ?? App\Services\Ejecucion\Hoy::texto()" />
            <x-formulario.campo name="horas" label="Horas" inputmode="decimal" requerido ayuda="Con coma decimal, de 0,01 a 24; por ejemplo 2,5."
                :value="$registro ? App\Services\Ejecucion\Horas::aTexto($registro->horas) : null" />
            <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="500" filas="2" :value="$registro?->descripcion" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $registro ? 'Guardar los cambios' : 'Registrar las horas' }}</x-formulario.boton>
                <x-ui.enlace :href="route('ejecucion.trabajo.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($registro)
        @include('planificacion.partes.eliminar', [
            'accion' => route('ejecucion.horas.destroy', [$proyecto, $registro->id]),
            'titulo' => '¿Eliminar este registro de horas?',
            'confirmar' => 'Sí, eliminar las horas',
            'consecuencias' => 'Su costo dejará de contar en el costo real del proyecto. Sus datos quedan en la bitácora.',
            'impedimento' => null,
            'id' => 'eliminar-horas',
        ])
    @endif
@endsection
