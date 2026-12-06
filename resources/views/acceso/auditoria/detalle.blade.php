{{-- Detalle de una entrada de la bitácora (spec 002, historia 5; FR-025, FR-028). Solo lectura. --}}
@extends('layouts.app')

@section('titulo', 'Detalle de la bitácora')

@php($zona = config('app.display_timezone'))
@php($volver = url()->previous() === url()->current() ? route('auditoria.index') : url()->previous())

@section('contenido')
    <x-ui.encabezado-pagina :titulo="$registro->descripcion_accion"
        :migas="[['Bitácora', $volver], ['Detalle']]" />

    <x-ui.tarjeta titulo="Datos de la acción" id="titulo-datos" class="max-w-lectura">
        <x-ui.datos>
            <dt>Fecha y hora</dt>
            <dd><time datetime="{{ $registro->ocurrido_en->toIso8601ZuluString() }}">{{ $registro->ocurrido_en->timezone($zona)->format('d/m/Y H:i:s') }}</time> (Guayaquil)</dd>
            <dt>Acción</dt>
            <dd>{{ $registro->descripcion_accion }} <code class="font-mono text-pequeno text-texto-secundario">{{ $registro->accion }}</code></dd>
            <dt>Persona</dt>
            <dd>{{ $registro->actor_nombre }}@if ($registro->actor_correo) &lt;{{ $registro->actor_correo }}&gt;@endif @if ($registro->actor_rol) · {{ App\Models\Rol::tryFrom($registro->actor_rol)?->etiqueta() ?? $registro->actor_rol }}@endif</dd>
            <dt>Elemento</dt>
            <dd>@if ($registro->elemento_tipo){{ $registro->elemento_tipo }}: {{ $registro->elemento_descripcion }} <span class="text-pequeno text-texto-secundario">(id {{ $registro->elemento_id }})</span>@else — @endif</dd>
            @if ($registro->proyecto_id)
                <dt>Proyecto</dt>
                <dd>{{ $registro->proyecto_id }}</dd>
            @endif
            <dt>IP</dt>
            <dd>{{ $registro->ip ?? '—' }}</dd>
            <dt>Navegador</dt>
            <dd class="break-all">{{ $registro->navegador ?? '—' }}</dd>
        </x-ui.datos>
    </x-ui.tarjeta>

    <section aria-labelledby="titulo-cambios" class="flex flex-col gap-3">
        <h2 id="titulo-cambios" class="text-titulo-seccion font-semibold text-texto">Cambios</h2>
        <x-ui.tabla id="cambios" titulo="Valores antes y después de la acción" :vacia="empty($registro->cambios)">
            <x-slot:cabecera>
                <th scope="col">Campo</th>
                <th scope="col">Valor anterior</th>
                <th scope="col">Valor nuevo</th>
            </x-slot:cabecera>
            @foreach ($registro->cambios ?? [] as $cambio)
                <tr>
                    <th scope="row">{{ $cambio['campo'] }}</th>
                    <td>@include('acceso.auditoria._valor', ['valor' => $cambio['anterior']])</td>
                    <td>@include('acceso.auditoria._valor', ['valor' => $cambio['nuevo']])</td>
                </tr>
            @endforeach
            <x-slot:vacio>
                <p class="text-texto-secundario">Esta acción no cambió ningún valor.</p>
            </x-slot:vacio>
        </x-ui.tabla>
    </section>

    @if (! empty($registro->datos))
        <x-ui.tarjeta titulo="Datos adicionales" id="titulo-adicionales" class="max-w-lectura">
            <x-ui.datos>
                @foreach ($registro->datos as $clave => $valor)
                    <dt>{{ $clave }}</dt>
                    <dd>@include('acceso.auditoria._valor', ['valor' => $valor])</dd>
                @endforeach
            </x-ui.datos>
        </x-ui.tarjeta>
    @endif
@endsection
