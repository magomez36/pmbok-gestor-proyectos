{{-- Contenido de una versión de una línea base, solo lectura (spec 008, FR-011). --}}
@extends('control.partes.pagina', [
    'titulo' => $linea->tipo->etiqueta().', versión '.$linea->version,
    'descripcion' => ($linea->vigente ? 'Versión vigente' : 'Versión anterior').($linea->motivo ? ': '.$linea->motivo : ''),
    'actual' => 'lineas-base',
    'migas' => [['Líneas base', route('control.lineas-base.index', $proyecto)]],
])

@use('App\Models\Enums\TipoLineaBase')
@use('App\Support\Dinero')

@section('control')
    @switch($linea->tipo)
        @case(TipoLineaBase::Alcance)
            <x-ui.tabla id="contenido-linea" :titulo="count($linea->contenido['elementos']).' elementos del alcance'">
                <x-slot:cabecera><th scope="col">Código</th><th scope="col">Nombre</th><th scope="col">Tipo</th></x-slot:cabecera>
                @foreach ($linea->contenido['elementos'] as $elemento)
                    <tr>
                        <th scope="row">{{ $elemento['codigo'] }}</th>
                        <td>{{ $elemento['nombre'] }}</td>
                        <td>{{ App\Models\Enums\TipoElementoAlcance::from($elemento['tipo'])->etiqueta() }}</td>
                    </tr>
                @endforeach
            </x-ui.tabla>
            @break
        @case(TipoLineaBase::Cronograma)
            <x-ui.tabla id="contenido-linea" :titulo="count($linea->contenido['actividades']).' actividades e hitos'">
                <x-slot:cabecera><th scope="col">Actividad</th><th scope="col">Inicio</th><th scope="col">Fin</th><th scope="col">Valor planificado</th></x-slot:cabecera>
                @foreach ($linea->contenido['actividades'] as $actividad)
                    <tr>
                        <th scope="row">{{ $actividad['nombre'] }}</th>
                        <td><x-ui.fecha :valor="App\Services\Control\DiaVisible::de($actividad['inicio'])" formato="fecha" /></td>
                        <td><x-ui.fecha :valor="App\Services\Control\DiaVisible::de($actividad['fin'])" formato="fecha" /></td>
                        <td>{{ $actividad['es_hito'] ? 'Hito' : Dinero::formatear($actividad['valor_planificado_centavos']) }}</td>
                    </tr>
                @endforeach
            </x-ui.tabla>
            @break
        @case(TipoLineaBase::Costo)
            <x-ui.tabla id="contenido-linea" :titulo="'Presupuesto a la conclusión, sin la reserva: '.Dinero::formatear($linea->contenido['total_centavos'])">
                <x-slot:cabecera><th scope="col">Partida</th><th scope="col">Categoría</th><th scope="col">Importe</th></x-slot:cabecera>
                @foreach ($linea->contenido['partidas'] as $partida)
                    <tr>
                        <th scope="row">{{ $partida['descripcion'] }}</th>
                        <td>{{ $categorias[$partida['categoria']] ?? $partida['categoria'] }}</td>
                        <td>{{ Dinero::formatear($partida['monto_centavos']) }}</td>
                    </tr>
                @endforeach
            </x-ui.tabla>
            @break
    @endswitch
@endsection
