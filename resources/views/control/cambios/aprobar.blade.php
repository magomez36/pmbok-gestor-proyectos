{{-- Aprobación de una solicitud de cambio: cómo se aplica a la planificación y el comentario (spec 008, FR-008, FR-009; research D-03). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Aprobar '.$solicitud->codigo,
    'descripcion' => $solicitud->titulo,
    'migas' => [['Solicitudes de cambio', route('control.cambios.index', $proyecto)], [$solicitud->codigo, route('control.cambios.show', [$proyecto, $solicitud->id])]],
])

@use('App\Models\Enums\TipoLineaBase')

@php
    $afecta = fn (TipoLineaBase $tipo) => in_array($tipo, $solicitud->lineas_afectadas, true);
    $dias = $solicitud->impacto['cronograma_dias'];
    $dia = fn ($fecha) => App\Support\Fechas::formatear(App\Services\Control\DiaVisible::de($fecha), 'fecha');
@endphp

@section('control')
    <x-ui.alerta tipo="advertencia" titulo="La aprobación no se puede deshacer">
        Se creará una versión nueva de: {{ collect($lineas)->map(fn ($tipo) => mb_strtolower($tipo->etiqueta()))->implode(', ') }}. Las versiones actuales se conservan en el historial.
        @if ($afecta(TipoLineaBase::Costo) && ! $afecta(TipoLineaBase::Cronograma))
            El cronograma también cambia de versión porque reparte el presupuesto entre las actividades; sus fechas no cambian.
        @endif
    </x-ui.alerta>

    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('control.cambios.aprobar.store', [$proyecto, $solicitud->id])" titulo="titulo-pagina">
            @if ($afecta(TipoLineaBase::Alcance))
                <x-formulario.seleccion name="elemento_id" label="Elemento del alcance" vacia="Elemento nuevo" :opciones="$elementos" ayuda="Añade uno nuevo o elige el que cambia de nombre." />
                <x-formulario.campo name="elemento_nombre" label="Nombre del elemento" maxlength="150" autocomplete="off" ayuda="Cómo se llamará a partir de ahora." requerido />
            @endif

            @if ($afecta(TipoLineaBase::Cronograma))
                @if ($actividades->isEmpty())
                    <x-ui.alerta tipo="advertencia" titulo="No hay actividades sin terminar">Un cambio de plazo necesita al menos una. Corrige el análisis o rechaza la solicitud.</x-ui.alerta>
                    <x-formulario.error id="campo-actividades" :mensaje="$errors->first('actividades')" />
                @else
                    @include('control.partes.casillas', [
                        'name' => 'actividades',
                        'leyenda' => 'Actividades que cambian de fecha ('.($dias > 0 ? '+' : '').$dias.(abs($dias) === 1 ? ' día)' : ' días)'),
                        'ayuda' => 'Las que ya empezaron conservan el inicio y mueven el fin; las demás mueven las dos fechas.',
                        'opciones' => $actividades->mapWithKeys(fn ($a) => [$a->id => $a->nombre.' ('.$dia($a->inicio_planificado).' a '.$dia($a->fin_planificado).')'])->all(),
                        'elegidas' => [],
                    ])
                @endif
            @endif

            @if ($afecta(TipoLineaBase::Costo))
                <x-formulario.seleccion name="actividad_costo_id" :label="'Actividad que recibe el costo ('.App\Support\Dinero::formatear($solicitud->impacto['costo_centavos']).')'" vacia="Elige una actividad"
                    :opciones="$actividades->reject(fn ($a) => $a->es_hito)->pluck('nombre', 'id')->all()" ayuda="Su valor planificado cambia en ese importe." requerido />
                <x-formulario.seleccion name="categoria" label="Categoría del presupuesto" vacia="Elige una categoría" :opciones="$categorias" requerido />
            @endif

            <x-formulario.area-texto name="comentario" label="Comentario de la decisión" maxlength="1000" filas="4" ayuda="Quién la aprobó y en qué condiciones. Quedará en la solicitud y en la bitácora. Hasta 1000 caracteres." requerido />
            <x-formulario.acciones>
                <x-formulario.boton>Registrar la aprobación</x-formulario.boton>
                <x-ui.enlace :href="route('control.cambios.show', [$proyecto, $solicitud->id])">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
