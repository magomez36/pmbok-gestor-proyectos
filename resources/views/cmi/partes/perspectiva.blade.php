{{--
    Una perspectiva del cuadro de mando integral (spec 010, FR-001, FR-003; research D-03): sus indicadores y la tabla de
    las mediciones guardadas, que es la alternativa en texto de las líneas de tendencia.
    perspectiva: App\Models\Enums\PerspectivaCmi. indicadores: list<App\Services\Cmi\IndicadorEvaluado>.
--}}
@php($fechas = App\Services\Cmi\PerspectivasProyecto::fechas($indicadores))

<section aria-labelledby="titulo-{{ $perspectiva->value }}" class="flex flex-col gap-4">
    <h3 id="titulo-{{ $perspectiva->value }}" class="text-titulo-tarjeta font-semibold text-texto">{{ $perspectiva->etiqueta() }}</h3>

    <x-ui.tabla :id="'indicadores-'.$perspectiva->value" :titulo="'Indicadores de la perspectiva '.mb_strtolower($perspectiva->etiqueta())">
        <x-slot:cabecera>
            <th scope="col">Indicador</th>
            <th scope="col">Valor</th>
            <th scope="col">Meta</th>
            <th scope="col">Semáforo</th>
            <th scope="col">Tendencia</th>
        </x-slot:cabecera>
        @foreach ($indicadores as $indicador)
            <tr>
                <th scope="row">{{ $indicador->definicion->nombre }}</th>
                <td>{{ $indicador->texto($indicador->valor) }}</td>
                <td>{{ $indicador->texto($indicador->definicion->meta) }}</td>
                <td>
                    @if ($indicador->semaforo)
                        <x-ui.semaforo :estado="$indicador->semaforo->value">{{ ucfirst($indicador->semaforo->situacion()) }}</x-ui.semaforo>
                    @else
                        Sin semáforo
                    @endif
                </td>
                <td>
                    <span class="flex flex-wrap items-center gap-3">
                        @if ($puntos = $indicador->tendencia->puntos())
                            <svg aria-hidden="true" focusable="false" viewBox="0 0 {{ App\Services\Cmi\Tendencia::ANCHO }} {{ App\Services\Cmi\Tendencia::ALTO }}" class="h-6 w-25 text-primario" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="{{ $puntos }}" /></svg>
                        @endif
                        {{ $indicador->tendencia->direccion() }}
                    </span>
                </td>
            </tr>
        @endforeach
    </x-ui.tabla>

    @if ($fechas === [])
        <p class="text-pequeno text-texto-secundario">Todavía no hay mediciones guardadas.</p>
    @else
        <x-ui.tabla :id="'mediciones-'.$perspectiva->value" :titulo="'Mediciones guardadas de la perspectiva '.mb_strtolower($perspectiva->etiqueta()).', de la más antigua a la más reciente'">
            <x-slot:cabecera>
                <th scope="col">Indicador</th>
                @foreach ($fechas as $fecha)
                    <th scope="col"><x-ui.fecha :valor="App\Services\Control\DiaVisible::de($fecha)" formato="fecha" /></th>
                @endforeach
            </x-slot:cabecera>
            @foreach ($indicadores as $indicador)
                @continue($indicador->tendencia->valores === [])
                <tr>
                    <th scope="row">{{ $indicador->definicion->nombre }}</th>
                    @foreach ($fechas as $fecha)
                        <td>{{ $indicador->texto($indicador->tendencia->valores[$fecha] ?? null) }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-ui.tabla>
    @endif
</section>
