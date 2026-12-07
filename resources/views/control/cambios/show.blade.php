{{-- Ficha de una solicitud de cambio: datos, impacto, decisión y líneas base que generó (spec 008, historia 2). --}}
@extends('control.partes.pagina', [
    'titulo' => $solicitud->codigo.' · '.$solicitud->titulo,
    'actual' => 'cambios',
    'migas' => [['Solicitudes de cambio', route('control.cambios.index', $proyecto)]],
])

@php
    $analizada = $solicitud->lineas_afectadas !== [];
    $dias = $solicitud->impacto['cronograma_dias'];
@endphp

@if ($puedeEditar)
    @section('acciones')
        @if ($puedeDecidir)
            <x-formulario.boton :href="route('control.cambios.aprobar.create', [$proyecto, $solicitud->id])">Aprobar</x-formulario.boton>
            <x-formulario.boton variante="secundario" :href="route('control.cambios.rechazar.create', [$proyecto, $solicitud->id])">Rechazar</x-formulario.boton>
        @endif
        <x-formulario.boton :variante="$puedeDecidir ? 'secundario' : 'primario'" :href="route('control.cambios.analisis.edit', [$proyecto, $solicitud->id])">{{ $analizada ? 'Corregir el análisis' : 'Analizar el impacto' }}</x-formulario.boton>
        <x-formulario.boton variante="secundario" :href="route('control.cambios.edit', [$proyecto, $solicitud->id])">Editar</x-formulario.boton>
    @endsection
@endif

@section('control')
    <x-ui.tarjeta titulo="Solicitud" id="titulo-solicitud">
        <x-ui.datos>
            <dt>Estado</dt>
            <dd>@include('control.partes.estado-cambio', ['estado' => $solicitud->estado])</dd>
            <dt>Registrada</dt>
            <dd><x-ui.fecha :valor="$solicitud->solicitada_en" /> · {{ $solicitud->solicitada_por['nombre'] }}</dd>
            <dt>Descripción</dt>
            <dd class="whitespace-pre-line">{{ $solicitud->descripcion }}</dd>
            <dt>Justificación</dt>
            <dd class="whitespace-pre-line">{{ $solicitud->justificacion }}</dd>
        </x-ui.datos>
    </x-ui.tarjeta>

    <x-ui.tarjeta titulo="Análisis de impacto" id="titulo-impacto">
        @if ($analizada)
            <x-ui.datos>
                <dt>Líneas base afectadas</dt>
                <dd>{{ collect($solicitud->lineas_afectadas)->map(fn ($linea) => $linea->etiqueta())->implode(', ') }}</dd>
                <dt>Alcance</dt>
                <dd class="whitespace-pre-line">{{ $solicitud->impacto['alcance'] ?: 'Sin impacto' }}</dd>
                <dt>Cronograma</dt>
                <dd>{{ $dias === 0 ? 'Sin impacto' : $dias.(abs($dias) === 1 ? ' día' : ' días') }}</dd>
                <dt>Costo</dt>
                <dd>{{ $solicitud->impacto['costo_centavos'] === 0 ? 'Sin impacto' : App\Support\Dinero::formatear($solicitud->impacto['costo_centavos']) }}</dd>
                <dt>Riesgos</dt>
                <dd class="whitespace-pre-line">{{ $solicitud->impacto['riesgos'] }}</dd>
                <dt>Calidad</dt>
                <dd class="whitespace-pre-line">{{ $solicitud->impacto['calidad'] }}</dd>
            </x-ui.datos>
        @else
            <p>Todavía no se ha analizado. Hace falta el análisis para poder decidir.</p>
        @endif
    </x-ui.tarjeta>

    @if ($solicitud->decision)
        <x-ui.tarjeta titulo="Decisión" id="titulo-decision">
            <x-ui.datos>
                <dt>Resultado</dt>
                <dd>@include('control.partes.estado-cambio', ['estado' => $solicitud->estado])</dd>
                <dt>Registrada</dt>
                <dd><x-ui.fecha :valor="Carbon\CarbonImmutable::parse($solicitud->decision['en'])" /> · {{ $solicitud->decision['por']['nombre'] }}</dd>
                <dt>Comentario</dt>
                <dd class="whitespace-pre-line">{{ $solicitud->decision['comentario'] }}</dd>
                @if ($versiones->isNotEmpty())
                    <dt>Líneas base nuevas</dt>
                    <dd>
                        <ul class="flex flex-col gap-1">
                            @foreach ($versiones as $version)
                                <li><x-ui.enlace :href="route('control.lineas-base.show', [$proyecto, $version->id])">{{ $version->tipo->etiqueta() }}, versión {{ $version->version }}</x-ui.enlace></li>
                            @endforeach
                        </ul>
                    </dd>
                @endif
            </x-ui.datos>
        </x-ui.tarjeta>
    @endif
@endsection
