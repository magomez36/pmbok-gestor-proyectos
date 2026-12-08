{{--
    Entregables presentados al cliente (spec 007, historia 5; FR-018 a FR-020). Un entregable rechazado vuelve a trabajo;
    el historial conserva cada presentación con su decisión y su motivo.
--}}
@extends('ejecucion.partes.pagina', [
    'titulo' => 'Entregables al cliente',
    'descripcion' => 'Los productos que se presentan al cliente para su aceptación. Si el cliente rechaza uno, vuelve a trabajo con el motivo y se puede presentar de nuevo; la aceptación es definitiva.',
    'actual' => 'entregables',
])

@php
    use App\Models\Enums\EstadoEntregableProducto as Estado;
    use App\Services\Ejecucion\EntregasService;
    use App\Services\Planificacion\EntregablesPlanificacion as E;
    use Carbon\CarbonImmutable;
    $presentaciones = $entregables->flatMap(fn ($entregable) => collect($entregable->presentaciones ?? [])->map(fn ($p) => [...$p, 'entregable' => $entregable->nombre]))
        ->sortByDesc('presentado_en')->values();
@endphp

@section('acciones')
    @if ($editable && $entregables->isNotEmpty())
        <x-formulario.boton :href="route('ejecucion.entregables.create', $proyecto)">Añadir un entregable</x-formulario.boton>
    @endif
@endsection

@section('ejecucion')
    <x-ui.tabla id="entregables" :vacia="$entregables->isEmpty()" :titulo="E::plural($entregables->count(), 'entregable', 'entregables').' al cliente'">
        <x-slot:cabecera>
            <th scope="col">Entregable</th>
            <th scope="col">Elemento del alcance</th>
            <th scope="col">Estado</th>
            <th scope="col">Presentaciones</th>
            @if ($editable)
                <th scope="col"><span class="sr-only">Acciones</span></th>
            @endif
        </x-slot:cabecera>

        @foreach ($entregables as $entregable)
            <tr>
                <th scope="row">{{ $entregable->nombre }}</th>
                <td>{{ $elementos[$entregable->elemento_alcance_id] ?? '—' }}</td>
                <td>
                    @switch($entregable->estado)
                        @case(Estado::Aceptado)
                            <x-ui.insignia tipo="exito">Aceptado</x-ui.insignia> el <x-ui.fecha :valor="$entregable->aceptado_en" formato="fecha" />
                            @break
                        @case(Estado::Rechazado)
                            <x-ui.insignia tipo="error">Rechazado (vuelve a trabajo)</x-ui.insignia>
                            @break
                        @case(Estado::Presentado)
                            <x-ui.insignia tipo="informacion">Presentado, pendiente de decisión</x-ui.insignia>
                            @break
                        @default
                            <x-ui.insignia>En trabajo</x-ui.insignia>
                    @endswitch
                </td>
                <td>{{ count($entregable->presentaciones ?? []) }}</td>
                @if ($editable)
                    <td>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                            @if (EntregasService::enTrabajo($entregable))
                                <x-ui.enlace :href="route('ejecucion.entregables.edit', [$proyecto, $entregable->id])">Editar<span class="sr-only"> {{ $entregable->nombre }}</span></x-ui.enlace>
                                <form method="POST" action="{{ route('ejecucion.entregables.presentar', [$proyecto, $entregable->id]) }}">
                                    @csrf
                                    <x-formulario.boton variante="secundario">Presentar al cliente<span class="sr-only"> {{ $entregable->nombre }}</span></x-formulario.boton>
                                </form>
                            @elseif ($entregable->estado === Estado::Presentado)
                                <x-ui.enlace :href="route('ejecucion.entregables.decision.create', [$proyecto, $entregable->id])">Registrar la decisión<span class="sr-only"> sobre {{ $entregable->nombre }}</span></x-ui.enlace>
                            @else
                                —
                            @endif
                        </div>
                    </td>
                @endif
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay entregables al cliente.">
                Añade los productos terminados que vas a presentar al cliente para que los acepte.
                @if ($editable)
                    <x-slot:acciones>
                        <x-formulario.boton :href="route('ejecucion.entregables.create', $proyecto)">Añadir el primer entregable</x-formulario.boton>
                    </x-slot:acciones>
                @endif
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>

    @if ($presentaciones->isNotEmpty())
        <x-ui.tabla id="presentaciones" :titulo="'Historial: '.E::plural($presentaciones->count(), 'presentación', 'presentaciones').', las más recientes primero'">
            <x-slot:cabecera>
                <th scope="col">Entregable</th>
                <th scope="col">Presentado</th>
                <th scope="col">Decisión</th>
                <th scope="col">Decidido</th>
                <th scope="col">Por</th>
                <th scope="col">Motivo</th>
            </x-slot:cabecera>

            @foreach ($presentaciones as $presentacion)
                <tr>
                    <th scope="row">{{ $presentacion['entregable'] }}</th>
                    <td><x-ui.fecha :valor="CarbonImmutable::parse($presentacion['presentado_en'])" /></td>
                    <td>{{ match ($presentacion['resultado']) { 'aceptado' => 'Aceptado', 'rechazado' => 'Rechazado', default => 'Pendiente' } }}</td>
                    <td><x-ui.fecha :valor="$presentacion['decidido_en'] ? CarbonImmutable::parse($presentacion['decidido_en']) : null" vacio="—" /></td>
                    <td>{{ $presentacion['decidido_por'] ?? '—' }}</td>
                    <td>{{ $presentacion['motivo'] ?? '—' }}</td>
                </tr>
            @endforeach
        </x-ui.tabla>
    @endif
@endsection
