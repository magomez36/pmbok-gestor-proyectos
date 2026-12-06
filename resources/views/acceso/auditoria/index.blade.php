{{-- Bitácora de auditoría: lista filtrable y paginada (spec 002, historia 5; FR-028). --}}
@extends('layouts.app')

@section('titulo', 'Bitácora de auditoría')

@php($hayFiltros = collect($filtros)->filter(fn ($valor) => filled($valor))->isNotEmpty())
@php($zona = config('app.display_timezone'))

@section('contenido')
    <x-ui.encabezado-pagina titulo="Bitácora de auditoría"
        descripcion="Registro de solo lectura de las acciones del sistema, de la más reciente a la más antigua. Las horas están en la zona de Guayaquil." />

    <x-formulario.resumen-errores />

    <x-ui.barra-filtros :action="route('auditoria.index')" etiqueta="Filtrar la bitácora" :activos="$hayFiltros">
        <x-formulario.seleccion name="persona" label="Persona" vacia="Todas" :value="$filtros['persona'] ?? null"
            :opciones="[App\Services\Acceso\Auditoria\FiltrosAuditoria::VISITANTE => 'Sin sesión (visitantes y procesos del sistema)'] + $opciones->personas" />
        <x-formulario.seleccion name="accion" label="Acción" vacia="Todas" :value="$filtros['accion'] ?? null" :opciones="$opciones->acciones" />
        <x-formulario.seleccion name="tipo" label="Tipo de elemento" vacia="Todos" :value="$filtros['tipo'] ?? null"
            :opciones="collect($opciones->tipos)->mapWithKeys(fn ($tipo) => [$tipo => $tipo])->all()" />
        <x-formulario.fecha name="desde" label="Desde (fecha)" :value="$filtros['desde'] ?? null" />
        <x-formulario.fecha name="hasta" label="Hasta (fecha, incluida)" :value="$filtros['hasta'] ?? null" />
    </x-ui.barra-filtros>

    <x-ui.tabla id="bitacora" :vacia="$registros->isEmpty()"
        :titulo="$registros->total().' '.($registros->total() === 1 ? 'entrada' : 'entradas').($hayFiltros ? ' con los filtros aplicados' : '').', de la más reciente a la más antigua'">
        <x-slot:cabecera>
            <th scope="col">Fecha y hora</th>
            <th scope="col">Persona</th>
            <th scope="col">Acción</th>
            <th scope="col">Elemento</th>
            <th scope="col">IP</th>
            <th scope="col"><span class="sr-only">Detalle</span></th>
        </x-slot:cabecera>

        @foreach ($registros as $registro)
            <tr>
                <td class="whitespace-nowrap"><time datetime="{{ $registro->ocurrido_en->toIso8601ZuluString() }}">{{ $registro->ocurrido_en->timezone($zona)->format('d/m/Y H:i:s') }}</time></td>
                <td>{{ $registro->actor_nombre }}@if ($registro->actor_correo)<br><span class="text-texto-secundario">{{ $registro->actor_correo }}</span>@endif</td>
                <th scope="row">{{ $registro->descripcion_accion }}</th>
                <td>@if ($registro->elemento_tipo){{ $registro->elemento_tipo }}: {{ $registro->elemento_descripcion ?? $registro->elemento_id }}@else<span class="text-texto-secundario">—</span>@endif</td>
                <td>{{ $registro->ip ?? '—' }}</td>
                <td><x-ui.enlace :href="route('auditoria.show', $registro)" class="inline-flex min-h-11 items-center whitespace-nowrap">Ver detalle<span class="sr-only"> de {{ $registro->descripcion_accion }} del {{ $registro->ocurrido_en->timezone($zona)->format('d/m/Y H:i:s') }}</span></x-ui.enlace></td>
            </tr>
        @endforeach

        <x-slot:vacio>
            @if ($hayFiltros)
                <x-ui.estado-vacio titulo="No hay entradas que coincidan con los filtros.">
                    Amplía el intervalo de fechas o quita algún filtro.
                    <x-slot:acciones><x-formulario.boton variante="secundario" :href="route('auditoria.index')">Quitar filtros</x-formulario.boton></x-slot:acciones>
                </x-ui.estado-vacio>
            @else
                <x-ui.estado-vacio titulo="Todavía no hay entradas en la bitácora.">
                    Aparecerán aquí en cuanto alguien inicie sesión o cambie algo en el sistema.
                </x-ui.estado-vacio>
            @endif
        </x-slot:vacio>
    </x-ui.tabla>

    <x-ui.paginacion :paginador="$registros" />
@endsection
