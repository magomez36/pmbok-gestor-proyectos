{{-- Alta y edición de una comunicación (spec 006, historia 7; FR-023; contracts/rutas-http.md → comunicaciones). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => $comunicacion ? 'Editar la comunicación' : 'Registrar una comunicación',
    'descripcion' => 'Los interesados que forman parte de la audiencia no se pueden eliminar del registro mientras estén aquí.',
    'migas' => [['Comunicaciones', route('planificacion.comunicaciones.index', $proyecto)]],
])

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$comunicacion ? route('planificacion.comunicaciones.update', [$proyecto, $comunicacion->id]) : route('planificacion.comunicaciones.store', $proyecto)"
            :metodo="$comunicacion ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.campo name="informacion" label="Información que se comunica" maxlength="500" autocomplete="off" requerido
                ayuda="Por ejemplo: informe de avance, revisión de hitos con el sponsor." :value="$comunicacion?->informacion" />
            @include('planificacion.partes.casillas', [
                'name' => 'interesado_ids',
                'leyenda' => 'Audiencia',
                'ayuda' => 'Interesados del registro del proyecto que reciben esta comunicación.',
                'opciones' => $audiencias,
                'elegidas' => $comunicacion?->interesado_ids ?? [],
            ])
            <x-formulario.campo name="metodo" label="Método" maxlength="150" requerido ayuda="Correo, reunión presencial, reunión virtual…" :value="$comunicacion?->metodo" />
            <x-formulario.campo name="frecuencia" label="Frecuencia" maxlength="150" requerido ayuda="Semanal, quincenal, en cada hito…" :value="$comunicacion?->frecuencia" />
            <x-formulario.campo name="formato" label="Formato" maxlength="150" requerido ayuda="Informe con indicadores, presentación y acta…" :value="$comunicacion?->formato" />
            <x-formulario.seleccion name="responsable_miembro_id" label="Responsable" vacia="Sin responsable" :opciones="$miembros" :value="$comunicacion?->responsable_miembro_id" />
            <x-formulario.acciones>
                <x-formulario.boton>{{ $comunicacion ? 'Guardar los cambios de la comunicación' : 'Registrar la comunicación' }}</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.comunicaciones.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($comunicacion)
        @include('planificacion.partes.eliminar', [
            'accion' => route('planificacion.comunicaciones.destroy', [$proyecto, $comunicacion->id]),
            'titulo' => '¿Eliminar la comunicación «'.$comunicacion->informacion.'»?',
            'confirmar' => 'Sí, eliminar la comunicación',
            'consecuencias' => 'Dejará de aparecer en el plan de comunicaciones. Sus datos quedan en la bitácora.',
            'impedimento' => null,
            'id' => 'eliminar-comunicacion',
        ])
    @endif
@endsection
