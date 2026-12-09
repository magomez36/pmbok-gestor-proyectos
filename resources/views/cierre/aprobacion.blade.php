{{-- Aprobación del cierre por el sponsor (spec 009, historia 4; FR-011, FR-012; contracts/rutas-http.md → aprobación). --}}
@extends('cierre.partes.pagina', [
    'titulo' => 'Aprobación del cierre',
    'descripcion' => 'Con los tres entregables del Cierre completos, registra la aprobación del cierre que da el sponsor. El cierre es definitivo: el proyecto queda archivado en solo lectura.',
    'actual' => 'aprobacion',
])

@section('cierre')
    @if ($proyecto->estaCerrado())
        <x-ui.alerta tipo="exito" titulo="Proyecto cerrado">
            <p>Cerrado el <x-ui.fecha :valor="$proyecto->cerrado_en" />.</p>
            @if ($transicion && $transicion['aprobacion'])
                <p>Aprobado por {{ $transicion['aprobacion']['nombre'] }} ({{ $transicion['aprobacion']['rol'] }}): «{{ $transicion['comentario'] }}»</p>
            @endif
        </x-ui.alerta>
    @elseif ($pendientes !== null)
        <x-ui.alerta tipo="advertencia" titulo="Todavía no se puede cerrar">
            <p>{{ $pendientes }}</p>
        </x-ui.alerta>
    @elseif ($editable)
        <x-ui.tarjeta class="max-w-formulario" titulo="Registrar la aprobación del cierre" id="titulo-aprobacion">
            <x-formulario.formulario metodo="GET" :action="route('cierre.aprobacion.show', $proyecto)" titulo="titulo-aprobacion">
                <input type="hidden" name="revisar" value="1">
                <x-formulario.fecha name="fecha_aprobacion" label="Fecha de la aprobación" :max="App\Support\Fechas::ahora()->toDateString()"
                    ayuda="El día en que el sponsor aprobó el cierre. No puede ser posterior a hoy." requerido />
                <x-formulario.campo name="aprobado_por" label="Quién aprobó" maxlength="150" autocomplete="off" ayuda="Por ejemplo: Rosa Vega." requerido />
                <x-formulario.campo name="rol_aprobador" label="Rol de quien aprobó" maxlength="150" autocomplete="off" ayuda="Por ejemplo: Sponsor, Comité de dirección." requerido />
                <x-formulario.area-texto name="comentario" label="Comentario" maxlength="1000" filas="4" ayuda="Con qué condiciones se aprueba el cierre; hasta 1000 caracteres." requerido />
                <x-formulario.acciones>
                    <x-formulario.boton>Revisar el cierre</x-formulario.boton>
                </x-formulario.acciones>
            </x-formulario.formulario>
        </x-ui.tarjeta>
    @else
        <p>Los tres entregables del Cierre están completos. La aprobación la registra el gerente del proyecto.</p>
    @endif
@endsection
