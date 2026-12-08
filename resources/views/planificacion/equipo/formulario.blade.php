{{-- Alta y edición de un miembro del equipo (spec 006, historia 1; FR-005, FR-006; contracts/rutas-http.md → equipo). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => $miembro ? 'Editar a '.$miembro->nombre : 'Registrar un miembro del equipo',
    'descripcion' => 'Los miembros del equipo no son usuarios del sistema. Los cambios quedan en la bitácora.',
    'migas' => [['Equipo', route('planificacion.equipo.index', $proyecto)]],
])

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$miembro ? route('planificacion.equipo.update', [$proyecto, $miembro->id]) : route('planificacion.equipo.store', $proyecto)"
            :metodo="$miembro ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.campo name="nombre" label="Nombre" maxlength="150" autocomplete="off" requerido :value="$miembro?->nombre" />
            <x-formulario.campo name="rol" label="Rol" maxlength="150" requerido ayuda="Por ejemplo: analista funcional, desarrolladora backend." :value="$miembro?->rol" />
            <x-formulario.campo name="correo" type="email" label="Correo" maxlength="254" autocomplete="off" :value="$miembro?->correo" />
            <x-formulario.campo name="dedicacion_porcentaje" label="Dedicación (%)" inputmode="numeric" requerido ayuda="Entre 1 y 100." :value="$miembro?->dedicacion_porcentaje" />
            <x-formulario.campo name="costo_hora" label="Costo por hora (USD)" inputmode="decimal" requerido ayuda="Usa coma para los decimales: 25,50."
                :value="$miembro ? App\Services\Planificacion\Importe::desdeCentavos($miembro->costo_hora_centavos) : null" />
            <x-formulario.fecha name="fecha_alta" label="Fecha de incorporación" requerido :value="$miembro?->fecha_alta" />
            <x-formulario.fecha name="fecha_baja" label="Fecha de baja" ayuda="Solo si la persona deja el equipo." :value="$miembro?->fecha_baja" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $miembro ? 'Guardar los cambios del miembro' : 'Registrar el miembro' }}</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.equipo.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($miembro)
        @include('planificacion.partes.eliminar', [
            'accion' => route('planificacion.equipo.destroy', [$proyecto, $miembro->id]),
            'titulo' => '¿Eliminar a '.$miembro->nombre.' del equipo?',
            'confirmar' => 'Sí, eliminar al miembro',
            'consecuencias' => 'Dejará de aparecer en el equipo y en la matriz RACI. Sus datos quedan en la bitácora.',
            'impedimento' => $impedimentoEliminar,
            'id' => 'eliminar-miembro',
        ])
    @endif
@endsection
