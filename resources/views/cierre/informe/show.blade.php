{{-- Informe final frente a las líneas base (spec 009, historia 2; FR-006 a FR-008; contracts/rutas-http.md → informe). --}}
@extends('cierre.partes.pagina', [
    'titulo' => 'Informe final',
    'descripcion' => 'Compara el resultado real con las líneas base vigentes de alcance, cronograma y costo, y con los criterios de calidad del plan.',
    'actual' => 'informe',
])

@php
    use App\Services\Cierre\ComparacionCierre;
    use App\Support\Dinero;

    $aprobado = $informe?->aprobado_en !== null;
    $indice = fn (?float $valor) => $valor === null ? 'Sin datos' : number_format($valor, 2, ',', '.');
    $importe = fn (?int $centavos) => $centavos === null ? 'Sin datos' : Dinero::formatear($centavos);
    [$alcance, $cronograma, $costo, $calidad] = [$comparacion['alcance'], $comparacion['cronograma'], $comparacion['costo'], $comparacion['calidad']];
@endphp

@if ($editable && ! $aprobado)
    @section('acciones')
        <x-formulario.boton :href="route('cierre.informe.edit', $proyecto)" :variante="$informe ? 'secundario' : 'primario'">{{ $informe ? 'Editar el informe' : 'Redactar el informe' }}</x-formulario.boton>
    @endsection
@endif

@section('cierre')
    @if ($aprobado)
        <x-ui.alerta tipo="exito" titulo="Informe aprobado">
            <p>Aprobado por {{ $informe->aprobado_por['nombre'] ?? 'Sistema' }} el <x-ui.fecha :valor="$informe->aprobado_en" />. La comparación quedó fijada con los datos de ese momento.</p>
        </x-ui.alerta>
    @elseif ($informe === null)
        <x-ui.estado-vacio titulo="Todavía no hay informe final">
            La comparación de abajo está calculada con los datos de hoy. Redacta el informe para añadir el resumen, las conclusiones y la evaluación de la calidad.
        </x-ui.estado-vacio>
    @endif

    @if ($informe)
        <x-ui.tarjeta titulo="Resumen y conclusiones" id="titulo-textos">
            <x-ui.datos>
                <dt>Resumen</dt>
                <dd class="whitespace-pre-line">{{ $informe->resumen }}</dd>
                <dt>Conclusiones</dt>
                <dd class="whitespace-pre-line">{{ $informe->conclusiones }}</dd>
            </x-ui.datos>
        </x-ui.tarjeta>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.tarjeta titulo="Alcance" id="titulo-alcance">
            <x-ui.datos>
                <dt>Planificado</dt><dd>{{ $alcance['planificado'] }}</dd>
                <dt>Real</dt><dd>{{ $alcance['real'] }}</dd>
                @if (($alcance['sin_terminar'] ?? []) !== [])
                    <dt>Sin terminar</dt><dd>{{ implode(', ', $alcance['sin_terminar']) }}</dd>
                @endif
                <dt>Comentario</dt><dd>{{ $alcance['comentario'] ?? '—' }}</dd>
            </x-ui.datos>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Cronograma" id="titulo-cronograma">
            <x-ui.datos>
                <dt>Fin planificado</dt><dd>@include('cierre.partes.dia', ['dia' => $cronograma['fin_planificado'], 'vacio' => 'Sin línea base de cronograma'])</dd>
                <dt>Fin real</dt><dd>@include('cierre.partes.dia', ['dia' => $cronograma['fin_real'], 'vacio' => 'Sin terminar: quedan actividades pendientes'])</dd>
                <dt>Diferencia</dt><dd>{{ ComparacionCierre::textoDiferencia($cronograma['diferencia_dias'] ?? ComparacionCierre::diferencia($cronograma['fin_planificado'] ?? null, $cronograma['fin_real'] ?? null)) }}</dd>
                @isset($cronograma['hitos_planificados'])
                    <dt>Hitos</dt><dd>{{ $cronograma['hitos_cumplidos'].' de '.$cronograma['hitos_planificados'] }} hitos cumplidos</dd>
                @endisset
                <dt>Comentario</dt><dd>{{ $cronograma['comentario'] ?? '—' }}</dd>
            </x-ui.datos>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Costo" id="titulo-costo">
            <x-ui.datos>
                <dt>Presupuesto (BAC)</dt><dd>{{ $importe($costo['bac_centavos']) }}</dd>
                <dt>Costo real (AC)</dt><dd>{{ $importe($costo['ac_centavos']) }}</dd>
                <dt>Valor ganado (EV)</dt><dd>{{ $importe($costo['ev_centavos'] ?? null) }}</dd>
                <dt>Valor planificado (PV)</dt><dd>{{ $importe($costo['pv_centavos'] ?? null) }}</dd>
                <dt>Índice de costo (CPI)</dt><dd>{{ $indice($costo['cpi'] ?? null) }}</dd>
                <dt>Índice de cronograma (SPI)</dt><dd>{{ $indice($costo['spi'] ?? null) }}</dd>
                <dt>Estimación a la conclusión (EAC)</dt><dd>{{ $importe($costo['eac_centavos'] ?? null) }}</dd>
                <dt>Fecha de corte</dt><dd>@include('cierre.partes.dia', ['dia' => $costo['fecha_corte'] ?? null])</dd>
                <dt>Comentario</dt><dd>{{ $costo['comentario'] ?? '—' }}</dd>
            </x-ui.datos>
        </x-ui.tarjeta>

        <x-ui.tarjeta titulo="Calidad" id="titulo-calidad">
            <p>{{ $calidad['criterios_cumplidos'].' de '.$calidad['criterios_totales'] }} criterios cumplidos</p>
            {{-- Un informe guardado solo con las claves del contrato de la 003 (research D-07) no tiene el detalle de cada criterio. --}}
            @if (($calidad['criterios'] ?? null) === [])
                <p class="text-texto-secundario">El plan del proyecto no tiene criterios de calidad.</p>
            @elseif (isset($calidad['criterios']))
                <ul class="mt-2 flex flex-col gap-2">
                    @foreach ($calidad['criterios'] as $criterio)
                        <li class="flex flex-wrap items-center gap-2">
                            <x-ui.insignia :tipo="$criterio['cumplido'] ? 'exito' : 'advertencia'">{{ $criterio['cumplido'] ? 'Cumplido' : 'No cumplido' }}</x-ui.insignia>
                            <span>{{ $criterio['descripcion'] }} (objetivo: {{ $criterio['objetivo'] }})</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <x-ui.datos class="mt-4"><dt>Comentario</dt><dd>{{ $calidad['comentario'] ?? '—' }}</dd></x-ui.datos>
        </x-ui.tarjeta>
    </div>

    @if ($editable && $informe)
        @if ($aprobado)
            <x-ui.confirmacion titulo="¿Reabrir el informe final?" :action="route('cierre.informe.reabrir', $proyecto)" metodo="DELETE"
                confirmar="Sí, reabrir el informe" disparador="Reabrir el informe…" id="reabrir-informe">
                <ul>
                    <li>El informe volverá a ser editable y se quitará su aprobación.</li>
                    <li>El entregable «Informe final frente a las líneas base» volverá a quedar pendiente.</li>
                </ul>
            </x-ui.confirmacion>
        @else
            <x-ui.confirmacion titulo="¿Aprobar el informe final?" :action="route('cierre.informe.aprobar', $proyecto)"
                confirmar="Sí, aprobar el informe" disparador="Aprobar el informe…" id="aprobar-informe">
                <ul>
                    <li>La comparación se recalculará con los datos de hoy y quedará fijada.</li>
                    <li>El informe ya no se podrá editar, salvo que se reabra.</li>
                </ul>
            </x-ui.confirmacion>
        @endif
    @endif
@endsection
