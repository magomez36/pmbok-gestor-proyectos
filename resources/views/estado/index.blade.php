@extends('layouts.app')

@section('titulo', 'Estado del sistema')

@section('contenido')
    @php($operativo = $estado->estado() === \App\Services\Estado\EstadoGlobal::Operativo)

    <x-ui.encabezado-pagina titulo="Estado del sistema" descripcion="Versión de la aplicación y conexión con sus dependencias." />

    <x-ui.alerta :tipo="$operativo ? 'exito' : 'error'" class="max-w-lectura">
        Estado general: {{ $estado->estado()->etiqueta() }}
    </x-ui.alerta>

    <div class="grid items-start gap-bloque lg:grid-cols-2">
        <x-ui.tarjeta titulo="Datos de la aplicación" id="titulo-datos">
            <x-ui.datos>
                <dt>Aplicación</dt>
                <dd>{{ $estado->aplicacion }}</dd>
                <dt>Versión</dt>
                <dd>{{ $estado->version }}</dd>
                <dt>Commit</dt>
                <dd>
                    @if ($estado->commitCorto() === null)
                        No disponible
                    @else
                        <code>{{ $estado->commitCorto() }}</code>
                    @endif
                </dd>
                <dt>Entorno</dt>
                <dd>{{ $estado->entorno }}</dd>
                <dt>Comprobado el</dt>
                <dd>
                    <x-ui.fecha :valor="$estado->comprobadoEn" formato="fecha-hora-segundos" />
                    <span class="text-texto-secundario">(hora de {{ $zonaHoraria }})</span>
                </dd>
            </x-ui.datos>
        </x-ui.tarjeta>

        <section aria-labelledby="titulo-dependencias" class="flex flex-col gap-3">
            <h2 id="titulo-dependencias" class="text-titulo-seccion font-semibold text-texto">Dependencias</h2>
            <x-ui.tabla id="dependencias" titulo="Estado de cada dependencia del sistema">
                <x-slot:cabecera>
                    <th scope="col">Dependencia</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Latencia</th>
                </x-slot:cabecera>
                @foreach ($estado->dependencias as $dependencia)
                    <tr>
                        <th scope="row">{{ $dependencia->etiqueta }}</th>
                        <td>
                            <x-ui.insignia :tipo="$dependencia->estaOperativa() ? 'exito' : 'error'">{{ $dependencia->estado->etiqueta() }}</x-ui.insignia>
                        </td>
                        <td>{{ $dependencia->latenciaMs === null ? '—' : $dependencia->latenciaMs.' ms' }}</td>
                    </tr>
                @endforeach
            </x-ui.tabla>
        </section>
    </div>
@endsection
