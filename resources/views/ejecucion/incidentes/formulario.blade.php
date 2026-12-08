{{-- Alta, edición y cambio de estado de un incidente (spec 007, historia 4; FR-015, FR-016; contracts/rutas-http.md → incidentes). --}}
@extends('ejecucion.partes.pagina', [
    'titulo' => $incidente ? 'Incidente '.$incidente->codigo : 'Registrar un incidente',
    'descripcion' => $incidente ? 'Estado actual: '.$incidente->estado->etiqueta().'.' : 'El código (INC-01, INC-02…) y la fecha del reporte se asignan al registrarlo.',
    'migas' => [['Incidentes', route('ejecucion.incidentes.index', $proyecto)]],
])

@php
    use App\Models\Enums\PrioridadIncidente;
    $prioridades = collect(PrioridadIncidente::cases())->mapWithKeys(fn ($prioridad) => [$prioridad->value => [$prioridad->etiqueta(), match ($prioridad) {
        PrioridadIncidente::Critica => 'Detiene el trabajo o al cliente.',
        PrioridadIncidente::Alta => 'Afecta a un entregable o a un plazo.',
        PrioridadIncidente::Media => 'Molesta, pero hay alternativa.',
        PrioridadIncidente::Baja => 'Puede esperar.',
    }]])->all();
@endphp

@section('ejecucion')
    @if ($incidente && $siguientes !== [])
        <x-ui.tarjeta titulo="Cambiar el estado" id="titulo-estado" class="max-w-formulario">
            <x-formulario.formulario :action="route('ejecucion.incidentes.estado', [$proyecto, $incidente->id])" metodo="PATCH" titulo="titulo-estado">
                <x-formulario.seleccion name="estado" label="Nuevo estado" requerido
                    :opciones="collect($siguientes)->mapWithKeys(fn ($estado) => [$estado->value => $estado === App\Models\Enums\EstadoIncidente::Abierto ? 'Abierto (reabrir)' : $estado->etiqueta()])->all()" />
                <x-formulario.area-texto name="resolucion" label="Resolución" maxlength="2000" filas="3"
                    ayuda="Obligatoria al pasar a Resuelto: qué se hizo para resolverlo." />
                <x-formulario.acciones>
                    <x-formulario.boton>Cambiar el estado</x-formulario.boton>
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>
    @endif

    <x-ui.tarjeta :titulo="$incidente ? 'Datos del incidente' : null" id="titulo-datos" class="max-w-formulario">
        <x-formulario.formulario :action="$incidente ? route('ejecucion.incidentes.update', [$proyecto, $incidente->id]) : route('ejecucion.incidentes.store', $proyecto)"
            :metodo="$incidente ? 'PUT' : 'POST'" :titulo="$incidente ? 'titulo-datos' : 'titulo-pagina'">
            <x-formulario.campo name="titulo" label="Título" maxlength="150" autocomplete="off" requerido :value="$incidente?->titulo" />
            <x-formulario.area-texto name="descripcion" label="Descripción" maxlength="2000" filas="3" requerido
                ayuda="Qué pasa, dónde y cómo reproducirlo." :value="$incidente?->descripcion" />
            <x-formulario.opciones name="prioridad" legend="Prioridad" requerido :opciones="$prioridades" :value="$incidente?->prioridad" />
            <x-formulario.seleccion name="responsable_miembro_id" label="Responsable" vacia="Elige un miembro del equipo" requerido :opciones="$miembros" :value="$incidente?->responsable_miembro_id" />
            <x-formulario.seleccion name="tarea_id" label="Tarea afectada" vacia="Ninguna" :opciones="$tareas" :value="$incidente?->tarea_id" />
            <x-formulario.opciones name="reportado_por_cliente" legend="¿Quién lo reportó?" requerido :value="$incidente ? ($incidente->reportado_por_cliente ? 'si' : 'no') : 'no'" :opciones="[
                'no' => ['El equipo', 'Se detectó dentro del proyecto.'],
                'si' => ['El cliente', 'Cuenta en el indicador de incidentes del cliente.'],
            ]" />
            <x-formulario.acciones>
                <x-formulario.boton :variante="$incidente ? 'secundario' : 'primario'">{{ $incidente ? 'Guardar los datos del incidente' : 'Registrar el incidente' }}</x-formulario.boton>
                <x-ui.enlace :href="route('ejecucion.incidentes.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
