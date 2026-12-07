{{-- Análisis de impacto de una solicitud de cambio (spec 008, FR-007). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Analizar el impacto de '.$solicitud->codigo,
    'descripcion' => $solicitud->titulo,
    'migas' => [['Solicitudes de cambio', route('control.cambios.index', $proyecto)], [$solicitud->codigo, route('control.cambios.show', [$proyecto, $solicitud->id])]],
])

@section('control')
    <x-ui.tarjeta class="max-w-formulario">
        <x-formulario.formulario :action="route('control.cambios.analisis.update', [$proyecto, $solicitud->id])" metodo="PUT" titulo="titulo-pagina">
            @include('control.partes.casillas', [
                'name' => 'lineas',
                'leyenda' => 'Líneas base afectadas',
                'ayuda' => 'Si se aprueba, cada una tendrá una versión nueva.',
                'opciones' => collect(App\Models\Enums\TipoLineaBase::cases())->mapWithKeys(fn ($tipo) => [$tipo->value => $tipo->etiqueta()])->all(),
                'elegidas' => array_map(fn ($tipo) => $tipo->value, $solicitud->lineas_afectadas),
            ])
            <x-formulario.area-texto name="alcance" label="Impacto en el alcance" maxlength="2000" filas="3" :value="$solicitud->impacto['alcance']" ayuda="Obligatorio si afecta al alcance: qué se añade o cambia." />
            <x-formulario.campo name="cronograma_dias" label="Días que suma al cronograma" inputmode="text" autocomplete="off" :value="$solicitud->impacto['cronograma_dias']" ayuda="Con signo menos si lo acorta. 0 si no afecta al cronograma." requerido />
            <x-formulario.campo name="costo" label="Costo que suma al presupuesto, en dólares" inputmode="text" autocomplete="off" :value="App\Services\Control\ImporteConSigno::desdeCentavos($solicitud->impacto['costo_centavos'])"
                ayuda="Por ejemplo 1.500,00; con signo menos si lo reduce. 0 si no afecta al costo." requerido />
            <x-formulario.area-texto name="riesgos" label="Impacto en los riesgos" maxlength="2000" filas="3" :value="$solicitud->impacto['riesgos']" requerido />
            <x-formulario.area-texto name="calidad" label="Impacto en la calidad" maxlength="2000" filas="3" :value="$solicitud->impacto['calidad']" requerido />
            <x-formulario.acciones>
                <x-formulario.boton>Guardar el análisis</x-formulario.boton>
                <x-ui.enlace :href="route('control.cambios.show', [$proyecto, $solicitud->id])">Cancelar</x-ui.enlace>
            </x-formulario.acciones>
        </x-formulario.formulario>
    </x-ui.tarjeta>
@endsection
