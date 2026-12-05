@extends('layouts.app')

@section('titulo', 'Estado del sistema')

@section('contenido')
    @php($operativo = $estado->estado() === \App\Services\Estado\EstadoGlobal::Operativo)

    <h1 class="text-2xl font-bold text-slate-900">Estado del sistema</h1>

    <p class="mt-4 inline-flex items-center gap-2 rounded-md border px-3 py-1 text-base font-semibold {{ $operativo ? 'border-green-700 bg-green-50 text-green-900' : 'border-red-700 bg-red-50 text-red-900' }}">
        <span aria-hidden="true">{{ $operativo ? '●' : '▲' }}</span>
        Estado general: {{ $estado->estado()->etiqueta() }}
    </p>

    <section aria-labelledby="titulo-datos" class="mt-8">
        <h2 id="titulo-datos" class="text-lg font-semibold text-slate-900">Datos de la aplicación</h2>
        <dl class="mt-3 grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-[max-content_1fr]">
            <dt class="font-medium text-slate-700">Aplicación</dt>
            <dd>{{ $estado->aplicacion }}</dd>
            <dt class="font-medium text-slate-700">Versión</dt>
            <dd>{{ $estado->version }}</dd>
            <dt class="font-medium text-slate-700">Entorno</dt>
            <dd>{{ $estado->entorno }}</dd>
            <dt class="font-medium text-slate-700">Comprobado el</dt>
            <dd>
                <time datetime="{{ $estado->comprobadoEn->toIso8601ZuluString() }}">
                    {{ $estado->comprobadoEn->setTimezone($zonaHoraria)->format('d/m/Y H:i:s') }}
                </time>
                <span class="text-slate-700">(hora de {{ $zonaHoraria }})</span>
            </dd>
        </dl>
    </section>

    <section aria-labelledby="titulo-dependencias" class="mt-8">
        <h2 id="titulo-dependencias" class="text-lg font-semibold text-slate-900">Dependencias</h2>
        <table class="mt-3 w-full max-w-xl border-collapse text-left">
            <caption class="sr-only">Estado de cada dependencia del sistema</caption>
            <thead>
                <tr class="border-b border-slate-300">
                    <th scope="col" class="py-2 pr-4 font-semibold">Dependencia</th>
                    <th scope="col" class="py-2 pr-4 font-semibold">Estado</th>
                    <th scope="col" class="py-2 font-semibold">Latencia</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($estado->dependencias as $dependencia)
                    <tr class="border-b border-slate-200">
                        <th scope="row" class="py-2 pr-4 font-normal">{{ $dependencia->etiqueta }}</th>
                        <td class="py-2 pr-4 font-semibold {{ $dependencia->estaOperativa() ? 'text-green-800' : 'text-red-800' }}">
                            {{ $dependencia->estado->etiqueta() }}
                        </td>
                        <td class="py-2">{{ $dependencia->latenciaMs === null ? '—' : $dependencia->latenciaMs.' ms' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
