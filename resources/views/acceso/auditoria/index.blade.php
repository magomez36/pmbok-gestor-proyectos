{{-- Bitácora de auditoría: lista filtrable y paginada (spec 002, historia 5; FR-028). --}}
@extends('layouts.app')

@section('titulo', 'Bitácora de auditoría')

@php($hayFiltros = collect($filtros)->filter(fn ($valor) => filled($valor))->isNotEmpty())
@php($zona = config('app.display_timezone'))

@section('contenido')
    <h1 class="mb-2 text-2xl font-bold text-slate-900">Bitácora de auditoría</h1>
    <p class="mb-6 text-slate-700">Registro de solo lectura de las acciones del sistema, de la más reciente a la más antigua. Las horas están en la zona de Guayaquil.</p>

    <x-formulario.resumen-errores />

    <search class="mb-6 block">
        <form method="GET" action="{{ route('auditoria.index') }}" aria-label="Filtrar la bitácora" class="grid gap-4 rounded-md border border-slate-300 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="flex flex-col gap-1">
                <label for="campo-persona" class="font-medium">Persona</label>
                <select id="campo-persona" name="persona" class="min-h-11 rounded-md border border-slate-500 px-3 py-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <option value="">Todas</option>
                    <option value="{{ App\Services\Acceso\Auditoria\FiltrosAuditoria::VISITANTE }}" @selected(($filtros['persona'] ?? null) === App\Services\Acceso\Auditoria\FiltrosAuditoria::VISITANTE)>Sin sesión (visitantes y procesos del sistema)</option>
                    @foreach ($opciones->personas as $id => $nombre)
                        <option value="{{ $id }}" @selected(($filtros['persona'] ?? null) === $id)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label for="campo-accion" class="font-medium">Acción</label>
                <select id="campo-accion" name="accion" class="min-h-11 rounded-md border border-slate-500 px-3 py-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <option value="">Todas</option>
                    @foreach ($opciones->acciones as $codigo => $descripcion)
                        <option value="{{ $codigo }}" @selected(($filtros['accion'] ?? null) === $codigo)>{{ $descripcion }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label for="campo-tipo" class="font-medium">Tipo de elemento</label>
                <select id="campo-tipo" name="tipo" class="min-h-11 rounded-md border border-slate-500 px-3 py-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">
                    <option value="">Todos</option>
                    @foreach ($opciones->tipos as $tipo)
                        <option value="{{ $tipo }}" @selected(($filtros['tipo'] ?? null) === $tipo)>{{ $tipo }}</option>
                    @endforeach
                </select>
            </div>
            @foreach (['desde' => 'Desde (fecha)', 'hasta' => 'Hasta (fecha, incluida)'] as $campo => $etiqueta)
                <div class="flex flex-col gap-1">
                    <label for="campo-{{ $campo }}" class="font-medium">{{ $etiqueta }}</label>
                    <input id="campo-{{ $campo }}" name="{{ $campo }}" type="date" value="{{ $filtros[$campo] ?? '' }}"
                           @error($campo) aria-invalid="true" aria-describedby="campo-{{ $campo }}-error" @enderror
                           class="min-h-11 rounded-md border px-3 py-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700 @error($campo) border-2 border-red-800 @else border-slate-500 @enderror">
                    @error($campo)
                        <p id="campo-{{ $campo }}-error" class="flex items-start gap-1 text-sm font-medium text-red-800"><span aria-hidden="true">▲</span><span><span class="sr-only">Error: </span>{{ $message }}</span></p>
                    @enderror
                </div>
            @endforeach
            <div class="flex flex-wrap items-end gap-4">
                <x-formulario.boton variante="secundario">Filtrar</x-formulario.boton>
                @if ($hayFiltros)
                    <a href="{{ route('auditoria.index') }}" class="inline-flex min-h-11 items-center font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Quitar filtros</a>
                @endif
            </div>
        </form>
    </search>

    @if ($registros->isEmpty())
        <div class="rounded-md border border-slate-300 bg-white p-6">
            @if ($hayFiltros)
                <p class="mb-3">No hay entradas que coincidan con los filtros.</p>
                <a href="{{ route('auditoria.index') }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Quitar filtros</a>
            @else
                <p>Todavía no hay entradas en la bitácora.</p>
            @endif
        </div>
    @else
        <div class="overflow-x-auto rounded-md border border-slate-300 bg-white">
            <table class="w-full text-left text-sm">
                <caption class="px-4 py-3 text-left text-slate-700">{{ $registros->total() }} {{ $registros->total() === 1 ? 'entrada' : 'entradas' }}{{ $hayFiltros ? ' con los filtros aplicados' : '' }}, de la más reciente a la más antigua</caption>
                <thead class="bg-slate-100">
                    <tr>
                        <th scope="col" class="px-4 py-2">Fecha y hora</th>
                        <th scope="col" class="px-4 py-2">Persona</th>
                        <th scope="col" class="px-4 py-2">Acción</th>
                        <th scope="col" class="px-4 py-2">Elemento</th>
                        <th scope="col" class="px-4 py-2">IP</th>
                        <th scope="col" class="px-4 py-2"><span class="sr-only">Detalle</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registros as $registro)
                        <tr class="border-t border-slate-200 align-top">
                            <td class="whitespace-nowrap px-4 py-2"><time datetime="{{ $registro->ocurrido_en->toIso8601ZuluString() }}">{{ $registro->ocurrido_en->timezone($zona)->format('d/m/Y H:i:s') }}</time></td>
                            <td class="px-4 py-2">{{ $registro->actor_nombre }}@if ($registro->actor_correo)<br><span class="text-slate-700">{{ $registro->actor_correo }}</span>@endif</td>
                            <th scope="row" class="px-4 py-2 font-medium">{{ $registro->descripcion_accion }}</th>
                            <td class="px-4 py-2">@if ($registro->elemento_tipo){{ $registro->elemento_tipo }}: {{ $registro->elemento_descripcion ?? $registro->elemento_id }}@else<span class="text-slate-600">—</span>@endif</td>
                            <td class="px-4 py-2">{{ $registro->ip ?? '—' }}</td>
                            <td class="px-4 py-2"><a href="{{ route('auditoria.show', $registro) }}" class="inline-flex min-h-11 items-center font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Ver detalle<span class="sr-only"> de {{ $registro->descripcion_accion }} del {{ $registro->ocurrido_en->timezone($zona)->format('d/m/Y H:i:s') }}</span></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $registros->links() }}</div>
    @endif
@endsection
