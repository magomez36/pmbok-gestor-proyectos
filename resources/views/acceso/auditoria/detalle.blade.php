{{-- Detalle de una entrada de la bitácora (spec 002, historia 5; FR-025, FR-028). Solo lectura. --}}
@extends('layouts.app')

@section('titulo', 'Detalle de la bitácora')

@php($zona = config('app.display_timezone'))

@section('contenido')
    <p class="mb-2"><a href="{{ url()->previous() === url()->current() ? route('auditoria.index') : url()->previous() }}" class="font-medium text-blue-800 underline underline-offset-2 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-blue-700">← Volver a la bitácora</a></p>
    <h1 class="mb-6 text-2xl font-bold text-slate-900">{{ $registro->descripcion_accion }}</h1>

    <dl class="mb-8 grid max-w-3xl gap-x-6 gap-y-3 rounded-md border border-slate-300 bg-white p-4 sm:grid-cols-[max-content_1fr]">
        <dt class="font-semibold">Fecha y hora</dt>
        <dd><time datetime="{{ $registro->ocurrido_en->toIso8601ZuluString() }}">{{ $registro->ocurrido_en->timezone($zona)->format('d/m/Y H:i:s') }}</time> (Guayaquil)</dd>
        <dt class="font-semibold">Acción</dt>
        <dd>{{ $registro->descripcion_accion }} <code class="text-sm text-slate-700">{{ $registro->accion }}</code></dd>
        <dt class="font-semibold">Persona</dt>
        <dd>{{ $registro->actor_nombre }}@if ($registro->actor_correo) &lt;{{ $registro->actor_correo }}&gt;@endif @if ($registro->actor_rol) · {{ App\Models\Rol::tryFrom($registro->actor_rol)?->etiqueta() ?? $registro->actor_rol }}@endif</dd>
        <dt class="font-semibold">Elemento</dt>
        <dd>@if ($registro->elemento_tipo){{ $registro->elemento_tipo }}: {{ $registro->elemento_descripcion }} <span class="text-sm text-slate-700">(id {{ $registro->elemento_id }})</span>@else — @endif</dd>
        @if ($registro->proyecto_id)
            <dt class="font-semibold">Proyecto</dt>
            <dd>{{ $registro->proyecto_id }}</dd>
        @endif
        <dt class="font-semibold">IP</dt>
        <dd>{{ $registro->ip ?? '—' }}</dd>
        <dt class="font-semibold">Navegador</dt>
        <dd class="break-all">{{ $registro->navegador ?? '—' }}</dd>
    </dl>

    <h2 class="mb-3 text-xl font-semibold text-slate-900">Cambios</h2>
    @if (empty($registro->cambios))
        <p class="mb-8 text-slate-700">Esta acción no cambió ningún valor.</p>
    @else
        <div class="mb-8 overflow-x-auto rounded-md border border-slate-300 bg-white">
            <table class="w-full text-left text-sm">
                <caption class="px-4 py-3 text-left text-slate-700">Valores antes y después de la acción</caption>
                <thead class="bg-slate-100">
                    <tr>
                        <th scope="col" class="px-4 py-2">Campo</th>
                        <th scope="col" class="px-4 py-2">Valor anterior</th>
                        <th scope="col" class="px-4 py-2">Valor nuevo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registro->cambios as $cambio)
                        <tr class="border-t border-slate-200 align-top">
                            <th scope="row" class="px-4 py-2 font-medium">{{ $cambio['campo'] }}</th>
                            <td class="px-4 py-2">@include('acceso.auditoria._valor', ['valor' => $cambio['anterior']])</td>
                            <td class="px-4 py-2">@include('acceso.auditoria._valor', ['valor' => $cambio['nuevo']])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (! empty($registro->datos))
        <h2 class="mb-3 text-xl font-semibold text-slate-900">Datos adicionales</h2>
        <dl class="grid max-w-3xl gap-x-6 gap-y-2 rounded-md border border-slate-300 bg-white p-4 sm:grid-cols-[max-content_1fr]">
            @foreach ($registro->datos as $clave => $valor)
                <dt class="font-semibold">{{ $clave }}</dt>
                <dd>@include('acceso.auditoria._valor', ['valor' => $valor])</dd>
            @endforeach
        </dl>
    @endif
@endsection
