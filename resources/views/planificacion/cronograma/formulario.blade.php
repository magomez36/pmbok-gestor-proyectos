{{-- Alta y edición de una actividad o hito (spec 006, historia 3; FR-011 a FR-013; contracts/rutas-http.md → cronograma). --}}
@extends('planificacion.partes.pagina', [
    'titulo' => $actividad ? 'Editar '.$actividad->nombre : 'Crear una actividad',
    'descripcion' => 'Las fechas deben respetar las dependencias. Un hito dura un solo día y no tiene valor planificado.',
    'migas' => [['Cronograma', route('planificacion.cronograma.index', $proyecto)]],
])

@php
    $tipos = collect(App\Models\Enums\TipoDependencia::cases())->mapWithKeys(fn ($tipo) => [$tipo->value => $tipo->etiqueta()])->all();
@endphp

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$actividad ? route('planificacion.cronograma.update', [$proyecto, $actividad->id]) : route('planificacion.cronograma.store', $proyecto)"
            :metodo="$actividad ? 'PUT' : 'POST'" titulo="titulo-pagina">
            <x-formulario.campo name="nombre" label="Nombre" maxlength="150" autocomplete="off" requerido :value="$actividad?->nombre" />
            <x-formulario.opciones name="es_hito" legend="¿Es un hito?" requerido :value="$actividad ? ($actividad->es_hito ? 'si' : 'no') : 'no'" :opciones="[
                'no' => ['No', 'Una actividad con duración y valor planificado.'],
                'si' => ['Sí', 'Un logro de un solo día, sin valor planificado.'],
            ]" />
            <x-formulario.seleccion name="elemento_alcance_id" label="Elemento del alcance" vacia="Sin elemento" :opciones="$elementos" :value="$actividad?->elemento_alcance_id"
                ayuda="Para aprobar la planificación, cada actividad que no es un hito necesita su elemento." />
            <x-formulario.fecha name="inicio_planificado" label="Inicio planificado" requerido :value="$actividad?->inicio_planificado" />
            <x-formulario.fecha name="fin_planificado" label="Fin planificado" requerido :value="$actividad?->fin_planificado" />
            <x-formulario.campo name="valor_planificado" label="Valor planificado (USD)" inputmode="decimal" requerido
                ayuda="Parte del presupuesto que se consume al hacerla. Usa coma para los decimales; 0 en un hito."
                :value="$actividad ? App\Services\Planificacion\Importe::desdeCentavos($actividad->valor_planificado_centavos) : null" />
            <x-formulario.seleccion name="responsable_miembro_id" label="Responsable" vacia="Sin responsable" :opciones="$miembros" :value="$actividad?->responsable_miembro_id" />
            <x-formulario.campo name="orden" label="Orden" inputmode="numeric" requerido ayuda="Desempata actividades que empiezan el mismo día." :value="$orden" />

            <fieldset class="flex flex-col gap-4">
                <legend class="font-medium text-texto">Predecesoras</legend>
                <p class="text-pequeno text-texto-secundario">
                    Fin a inicio: empieza cuando termina la predecesora (el mismo día o después). El desfase suma o resta días (−365 a 365).
                    Deja la predecesora vacía en las filas que no uses.
                </p>
                <x-formulario.error id="campo-dependencias" :mensaje="$errors->first('dependencias')" />
                @for ($i = 0; $i < $filas; $i++)
                    <div class="grid gap-campo md:grid-cols-3">
                        <x-formulario.seleccion :name="'dependencias['.$i.'][actividad_id]'" :id="'campo-dependencias-'.$i.'-actividad'" :label="'Predecesora '.($i + 1)"
                            vacia="Ninguna" :opciones="$predecesoras" :value="$dependencias[$i]['actividad_id'] ?? null" />
                        <x-formulario.seleccion :name="'dependencias['.$i.'][tipo]'" :id="'campo-dependencias-'.$i.'-tipo'" :label="'Tipo de la predecesora '.($i + 1)"
                            :opciones="$tipos" :value="$dependencias[$i]['tipo'] ?? 'fs'" />
                        <x-formulario.campo :name="'dependencias['.$i.'][desfase_dias]'" :id="'campo-dependencias-'.$i.'-desfase'" :label="'Desfase de la predecesora '.($i + 1).' (días)'"
                            inputmode="numeric" :value="$dependencias[$i]['desfase_dias'] ?? 0" />
                    </div>
                @endfor
            </fieldset>

            <x-formulario.acciones>
                <x-formulario.boton>{{ $actividad ? 'Guardar los cambios de la actividad' : 'Crear la actividad' }}</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.cronograma.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($actividad)
        @include('planificacion.partes.eliminar', [
            'accion' => route('planificacion.cronograma.destroy', [$proyecto, $actividad->id]),
            'titulo' => '¿Eliminar la actividad '.$actividad->nombre.'?',
            'confirmar' => 'Sí, eliminar la actividad',
            'consecuencias' => 'Dejará de aparecer en el cronograma. Sus datos quedan en la bitácora.',
            'impedimento' => $impedimentoEliminar,
            'id' => 'eliminar-actividad',
        ])
    @endif
@endsection
