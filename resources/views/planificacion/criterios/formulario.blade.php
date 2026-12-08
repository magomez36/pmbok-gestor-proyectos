{{-- Alta y edición de un criterio de calidad o de aceptación (spec 006, historia 8; FR-024; research D-20). --}}
@php($nombre = $tipo === 'calidad' ? 'criterio de calidad' : 'criterio de aceptación')
@extends('planificacion.partes.pagina', [
    'titulo' => ($criterio ? 'Editar el ' : 'Añadir un ').$nombre,
    'descripcion' => 'Los cambios quedan en la bitácora con su valor anterior y el nuevo.',
    'migas' => [['Calidad y aceptación', route('planificacion.criterios.index', $proyecto)]],
])

@section('planificacion')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="$criterio ? route('planificacion.criterios.update', [$proyecto, $tipo, $indice]) : route('planificacion.criterios.store', [$proyecto, $tipo])"
            :metodo="$criterio ? 'PUT' : 'POST'" titulo="titulo-pagina">
            @if ($criterio)
                <input type="hidden" name="original" value="{{ $criterio['descripcion'] }}">
            @endif
            <x-formulario.campo name="descripcion" label="Descripción" maxlength="500" autocomplete="off" requerido :value="$criterio['descripcion'] ?? null"
                :ayuda="$tipo === 'calidad' ? 'Qué se mide: disponibilidad, defectos, accesibilidad…' : 'Condición que debe cumplir un entregable para aceptarse.'" />
            @if ($tipo === 'calidad')
                <x-formulario.campo name="metrica" label="Métrica" maxlength="500" autocomplete="off" requerido ayuda="Cómo se mide: tiempo en línea mensual, defectos por versión…" :value="$criterio['metrica'] ?? null" />
                <x-formulario.campo name="objetivo" label="Objetivo" maxlength="500" autocomplete="off" requerido ayuda="El valor que hay que alcanzar: ≥ 99 %, 0…" :value="$criterio['objetivo'] ?? null" />
            @endif
            <x-formulario.acciones>
                <x-formulario.boton>{{ $criterio ? 'Guardar los cambios del criterio' : 'Añadir el criterio' }}</x-formulario.boton>
                <x-ui.enlace :href="route('planificacion.criterios.index', $proyecto)">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>

    @if ($criterio)
        @include('planificacion.partes.eliminar', [
            'accion' => route('planificacion.criterios.destroy', [$proyecto, $tipo, $indice]).'?original='.urlencode($criterio['descripcion']),
            'titulo' => '¿Eliminar el '.$nombre.' «'.$criterio['descripcion'].'»?',
            'confirmar' => 'Sí, eliminar el criterio',
            'consecuencias' => 'Dejará de formar parte del plan del proyecto. Sus datos quedan en la bitácora.',
            'impedimento' => null,
            'id' => 'eliminar-criterio',
        ])
    @endif
@endsection
