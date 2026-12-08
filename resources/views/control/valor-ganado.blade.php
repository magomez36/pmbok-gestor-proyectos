{{-- Valor ganado en una fecha de corte y mediciones guardadas (spec 008, historia 1; FR-001 a FR-004). --}}
@extends('control.partes.pagina', [
    'titulo' => 'Valor ganado',
    'descripcion' => 'Cuánto debería llevar hecho '.$proyecto->nombre.', cuánto lleva y cuánto ha costado, frente a sus líneas base.',
    'actual' => 'valor-ganado',
])

@php
    $indice = fn (?float $valor) => $valor === null ? 'Sin datos' : number_format($valor, 2, ',', '.');
    $dinero = fn (?int $centavos) => $centavos === null ? 'Sin datos' : App\Support\Dinero::formatear($centavos);
    $situacion = ['verde' => 'Dentro del plan', 'amarillo' => 'En riesgo', 'rojo' => 'Fuera del plan'];
    $importes = [
        ['Presupuesto a la conclusión (BAC)', $vg->bac, 'Presupuesto aprobado, sin la reserva.'],
        ['Valor planificado (PV)', $vg->pv, 'Valor del trabajo que debía estar hecho en la fecha de corte.'],
        ['Valor ganado (EV)', $vg->ev, 'Valor del trabajo que está hecho.'],
        ['Costo real (AC)', $vg->ac, 'Horas y costos registrados hasta la fecha de corte.'],
        ['Variación del costo (CV)', $vg->cv, 'EV − AC. Negativa: se ha gastado más de lo que vale lo hecho.'],
        ['Variación del cronograma (SV)', $vg->sv, 'EV − PV. Negativa: hay menos trabajo hecho que el planificado.'],
        ['Estimación a la conclusión (EAC)', $vg->eac, 'BAC ÷ CPI. Lo que costará el proyecto si sigue igual.'],
        ['Estimación hasta la conclusión (ETC)', $vg->etc, 'EAC − AC. Lo que falta por gastar.'],
        ['Variación a la conclusión (VAC)', $vg->vac, 'BAC − EAC. Negativa: el proyecto superaría su presupuesto.'],
    ];
@endphp

@section('control')
    @if ($sinLineasBase)
        <x-ui.estado-vacio titulo="Todavía no se puede medir.">{{ $sinLineasBase }} Entonces verás aquí el avance y el costo frente a lo planificado.</x-ui.estado-vacio>
    @else
        <x-ui.tarjeta titulo="Fecha de corte" id="titulo-corte">
            <x-formulario.formulario metodo="GET" :action="route('control.valor-ganado.show', $proyecto)" titulo="titulo-corte">
                <x-formulario.fecha name="corte" label="Medir hasta el día" :value="$corte" :max="App\Support\Fechas::ahora()->toDateString()" requerido />
                <x-formulario.acciones><x-formulario.boton variante="secundario">Calcular</x-formulario.boton></x-formulario.acciones>
            </x-formulario.formulario>
            @unless ($esHoy)
                <x-ui.alerta titulo="Corte en una fecha pasada">El avance es el actual, porque no se guarda el de cada día. El costo sí es el registrado hasta la fecha de corte.</x-ui.alerta>
            @endunless
        </x-ui.tarjeta>

        <section aria-labelledby="titulo-indices" class="flex flex-col gap-4">
            <h2 id="titulo-indices" class="text-titulo-seccion font-semibold text-texto">Desempeño al <x-ui.fecha :valor="App\Services\Control\DiaVisible::de($corte)" formato="fecha" /></h2>
            <x-ui.indicadores>
                @foreach ([['Desempeño del costo (CPI)', $vg->cpi, $colores['cpi']], ['Desempeño del cronograma (SPI)', $vg->spi, $colores['spi']]] as [$etiqueta, $valor, $color])
                    <x-ui.indicador :etiqueta="$etiqueta" :valor="$indice($valor)">
                        @if ($color)
                            <x-ui.semaforo :estado="$color">{{ $situacion[$color] }}</x-ui.semaforo>
                        @endif
                    </x-ui.indicador>
                @endforeach
            </x-ui.indicadores>

            <x-ui.tabla id="medidas" titulo="Medidas del valor ganado, en dólares">
                <x-slot:cabecera>
                    <th scope="col">Medida</th>
                    <th scope="col">Importe</th>
                    <th scope="col">Qué significa</th>
                </x-slot:cabecera>
                @foreach ($importes as [$medida, $importe, $significado])
                    <tr>
                        <th scope="row">{{ $medida }}</th>
                        <td>{{ $dinero($importe) }}</td>
                        <td>{{ $significado }}</td>
                    </tr>
                @endforeach
            </x-ui.tabla>

            @if ($gestiona)
                <x-formulario.formulario :action="route('control.valor-ganado.store', $proyecto)" titulo="titulo-indices">
                    <input type="hidden" name="corte" value="{{ $corte->toDateString() }}">
                    <x-formulario.acciones><x-formulario.boton>Guardar la medición</x-formulario.boton></x-formulario.acciones>
                </x-formulario.formulario>
            @endif
        </section>
    @endif

    <section aria-labelledby="titulo-historial" class="flex flex-col gap-4">
        <h2 id="titulo-historial" class="text-titulo-seccion font-semibold text-texto">Mediciones guardadas</h2>
        <x-ui.tabla id="historial" :vacia="$historial === []" titulo="De la más reciente a la más antigua">
            <x-slot:cabecera>
                <th scope="col">Fecha de corte</th>
                <th scope="col">CPI</th>
                <th scope="col">SPI</th>
            </x-slot:cabecera>
            @foreach ($historial as $medicion)
                <tr>
                    <th scope="row"><x-ui.fecha :valor="$medicion['corte']" formato="fecha" /></th>
                    <td>{{ $indice($medicion['cpi']) }}</td>
                    <td>{{ $indice($medicion['spi']) }}</td>
                </tr>
            @endforeach
            <x-slot:vacio>
                <x-ui.estado-vacio titulo="Todavía no hay mediciones guardadas.">Guarda una en cada corte para ver cómo evoluciona el proyecto.</x-ui.estado-vacio>
            </x-slot:vacio>
        </x-ui.tabla>
    </section>
@endsection
