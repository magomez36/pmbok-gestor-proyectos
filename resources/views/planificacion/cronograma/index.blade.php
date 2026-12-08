{{--
    Cronograma con vista de Gantt (spec 006, historia 3; FR-014; research D-14). Una tabla accesible: cada fila dice en
    texto todo lo que muestra su barra; la barra (aria-hidden) solo se posiciona con `style` (posición y tamaño, sin color).
--}}
@extends('planificacion.partes.pagina', [
    'titulo' => 'Cronograma',
    'descripcion' => 'Actividades, dependencias e hitos en vista de Gantt. El valor planificado de cada actividad reparte el presupuesto en el tiempo y es la base del valor ganado.',
    'actual' => 'cronograma',
])

@php
    use App\Services\Inicio\FechasInicio;
    use App\Services\Planificacion\EntregablesPlanificacion as E;
    $hitos = $actividades->where('es_hito', true)->count();
@endphp

@section('acciones')
    @if ($editable && $actividades->isNotEmpty())
        <x-formulario.boton :href="route('planificacion.cronograma.create', $proyecto)">Crear una actividad</x-formulario.boton>
    @endif
@endsection

@section('planificacion')
    @if ($incumplidas !== [])
        <x-ui.alerta tipo="advertencia" titulo="Dependencias que no se respetan">
            <ul class="list-disc ps-5">
                @foreach ($incumplidas as $mensaje)
                    <li>{{ $mensaje }}</li>
                @endforeach
            </ul>
        </x-ui.alerta>
    @endif

    @if ($avisoValor !== null)
        <x-ui.alerta tipo="advertencia" titulo="Valor planificado y presupuesto">{{ $avisoValor }}</x-ui.alerta>
    @endif

    @if ($actividades->isNotEmpty() && $hitos === 0)
        <x-ui.alerta tipo="informacion">Falta al menos un hito: un hito es una actividad de un solo día, sin valor planificado, que marca un logro del proyecto.</x-ui.alerta>
    @endif

    <x-ui.tabla id="gantt" :vacia="$actividades->isEmpty()"
        :titulo="$actividades->isEmpty() ? 'Cronograma' : E::plural($actividades->count(), 'actividad', 'actividades').', '.E::plural($hitos, 'hito', 'hitos').', del '.App\Support\Fechas::formatear(FechasInicio::diaVisible($plano['desde']), 'fecha').' al '.App\Support\Fechas::formatear(FechasInicio::diaVisible($plano['hasta']), 'fecha').', en orden de inicio'">
        <x-slot:cabecera>
            <th scope="col">Actividad</th>
            <th scope="col">Elemento del alcance</th>
            <th scope="col">Inicio</th>
            <th scope="col">Fin</th>
            <th scope="col">Duración</th>
            <th scope="col">Predecesoras</th>
            <th scope="col">Responsable</th>
            <th scope="col">Valor planificado</th>
            <th scope="col">
                Línea de tiempo
                <div aria-hidden="true" class="relative mt-1 h-5 min-w-60 font-normal text-texto-secundario">
                    @foreach ($plano['meses'] as $mes)
                        <span class="absolute top-0 whitespace-nowrap border-s border-borde ps-1" style="inset-inline-start: {{ $mes['posicion'] }}%">{{ $mes['etiqueta'] }}</span>
                    @endforeach
                </div>
            </th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($actividades as $actividad)
            @php
                $barra = $plano['barras'][$actividad->id];
                $dias = (int) $actividad->inicio_planificado->diffInDays($actividad->fin_planificado) + 1;
            @endphp
            <tr>
                <th scope="row">
                    {{ $actividad->nombre }}
                    @if ($actividad->es_hito)
                        <x-ui.insignia tipo="primario"><span aria-hidden="true">◆</span> Hito</x-ui.insignia>
                    @endif
                </th>
                <td>{{ $elementos[$actividad->elemento_alcance_id] ?? '—' }}</td>
                <td><x-ui.fecha :valor="FechasInicio::diaVisible($actividad->inicio_planificado)" formato="fecha" /></td>
                <td><x-ui.fecha :valor="FechasInicio::diaVisible($actividad->fin_planificado)" formato="fecha" /></td>
                <td>{{ $actividad->es_hito ? 'Hito' : E::plural($dias, 'día', 'días') }}</td>
                <td>
                    @forelse ($actividad->dependencias as $dependencia)
                        {{ $nombres[$dependencia['actividad_id']] ?? '—' }} ({{ mb_strtolower(App\Models\Enums\TipoDependencia::from($dependencia['tipo'])->etiqueta()) }}{{ $dependencia['desfase_dias'] !== 0 ? sprintf(', %+d %s', $dependencia['desfase_dias'], abs($dependencia['desfase_dias']) === 1 ? 'día' : 'días') : '' }})@if (! $loop->last)<br>@endif
                    @empty
                        —
                    @endforelse
                </td>
                <td>{{ $miembros[$actividad->responsable_miembro_id] ?? '—' }}</td>
                <td>{{ App\Support\Dinero::formatear($actividad->valor_planificado_centavos) }}</td>
                <td>
                    <div aria-hidden="true" class="relative h-4 min-w-60 rounded-insignia bg-superficie-alterna">
                        @if ($actividad->es_hito)
                            <span class="absolute -top-1 -translate-x-1/2 leading-none text-primario" style="inset-inline-start: {{ $barra['margen'] + $barra['ancho'] / 2 }}%">◆</span>
                        @else
                            <span class="absolute inset-y-0 rounded-insignia bg-primario" style="margin-inline-start: {{ $barra['margen'] }}%; inline-size: {{ $barra['ancho'] }}%"></span>
                        @endif
                    </div>
                </td>
                @if ($editable)
                    <td><x-ui.enlace :href="route('planificacion.cronograma.edit', [$proyecto, $actividad->id])">Editar<span class="sr-only"> {{ $actividad->nombre }}</span></x-ui.enlace></td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay actividades en el cronograma.">
                Crea las actividades de cada elemento del alcance con sus fechas, sus dependencias y su valor planificado, y al menos un hito.
                @if ($editable)
                    <x-slot:acciones>
                        <x-formulario.boton :href="route('planificacion.cronograma.create', $proyecto)">Crear la primera actividad</x-formulario.boton>
                    </x-slot:acciones>
                @endif
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>
@endsection
