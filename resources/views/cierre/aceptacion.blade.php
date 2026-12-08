{{-- Aceptación formal de los entregables (spec 009, historia 1; FR-004, FR-005; contracts/rutas-http.md → aceptación). --}}
@extends('cierre.partes.pagina', [
    'titulo' => 'Aceptación formal',
    'descripcion' => 'El cliente acepta formalmente los entregables del proyecto. Hace falta que todos estén aceptados y que no quede ninguna solicitud de cambio pendiente.',
    'actual' => 'aceptacion',
])

@php
    use App\Models\Enums\EstadoEntregableProducto;
@endphp

@section('cierre')
    @include('cierre.partes.registro', ['registro' => $registro, 'titulo' => 'Aceptación registrada'])

    <x-ui.tabla id="entregables-cliente" :titulo="$aceptacion['entregables']->count().' entregables al cliente, por nombre.'" :vacia="$aceptacion['entregables']->isEmpty()">
        <x-slot:cabecera>
            <th scope="col">Entregable</th>
            <th scope="col">Estado</th>
        </x-slot:cabecera>

        @foreach ($aceptacion['entregables'] as $entregable)
            <tr>
                <th scope="row">{{ $entregable->nombre }}</th>
                <td>
                    <x-ui.insignia :tipo="$entregable->estado === EstadoEntregableProducto::Aceptado ? 'exito' : 'advertencia'">{{ $entregable->estado->etiqueta() }}</x-ui.insignia>
                </td>
            </tr>
        @endforeach

        <x-slot:vacio>
            <x-ui.estado-vacio titulo="Todavía no hay entregables al cliente">
                Los entregables se registran y se presentan al cliente en la Ejecución; hace falta al menos uno aceptado.
                <x-slot:acciones><x-ui.enlace :href="route('ejecucion.entregables.index', $proyecto)">Ir a los entregables al cliente</x-ui.enlace></x-slot:acciones>
            </x-ui.estado-vacio>
        </x-slot:vacio>
    </x-ui.tabla>

    @if ($aceptacion['solicitudes']->isNotEmpty())
        <x-ui.tabla id="solicitudes-pendientes" :titulo="$aceptacion['solicitudes']->count().' solicitudes de cambio pendientes de decidir.'">
            <x-slot:cabecera>
                <th scope="col">Código</th>
                <th scope="col">Título</th>
                <th scope="col">Estado</th>
            </x-slot:cabecera>

            @foreach ($aceptacion['solicitudes'] as $solicitud)
                <tr>
                    <th scope="row"><x-ui.enlace :href="route('control.cambios.show', [$proyecto, $solicitud->id])">{{ $solicitud->codigo }}</x-ui.enlace></th>
                    <td>{{ $solicitud->titulo }}</td>
                    <td><x-ui.insignia tipo="advertencia">{{ $solicitud->estado->etiqueta() }}</x-ui.insignia></td>
                </tr>
            @endforeach
        </x-ui.tabla>
    @endif

    @if ($editable && ! $registro?->completado)
        @if ($aceptacion['motivo'] !== null)
            <x-ui.alerta tipo="advertencia" titulo="Todavía no se puede registrar">
                <p>{{ $aceptacion['motivo'] }}</p>
            </x-ui.alerta>
        @else
            <x-ui.tarjeta class="max-w-formulario" titulo="Registrar la aceptación formal" id="titulo-aceptacion">
                <x-formulario.formulario :action="route('cierre.aceptacion.store', $proyecto)" titulo="titulo-aceptacion">
                    <x-formulario.campo name="aceptado_por" label="Quién acepta por parte del cliente" maxlength="150" autocomplete="off" requerido />
                    <x-formulario.campo name="rol" label="Rol de quien acepta" maxlength="150" autocomplete="off" ayuda="Por ejemplo: Sponsor, Responsable del área usuaria." requerido />
                    <x-formulario.fecha name="fecha" label="Fecha de la aceptación" :max="App\Support\Fechas::ahora()->toDateString()" ayuda="No puede ser posterior a hoy." requerido />
                    <x-formulario.area-texto name="comentario" label="Comentario" maxlength="1000" filas="3" ayuda="Qué se acepta y con qué condiciones; hasta 1000 caracteres." requerido />
                    <x-formulario.acciones>
                        <x-formulario.boton>Registrar la aceptación formal</x-formulario.boton>
                    </x-formulario.acciones>
                </x-formulario.formulario>
            </x-ui.tarjeta>
        @endif
    @endif
@endsection
