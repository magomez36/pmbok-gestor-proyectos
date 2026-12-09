{{--
    Estado de un entregable del Cierre en su pantalla (spec 009, FR-003): completo con su referencia, o reabierto con el
    motivo. $registro: EntregableProyecto o null; $titulo: qué se registró ("Aceptación registrada").
--}}
@if ($registro?->completado)
    <x-ui.alerta tipo="exito" :titulo="$titulo">
        <p>{{ $registro->referencia['descripcion'] ?? $registro->comentario }}</p>
        <p>Registrado por {{ $registro->completado_por['nombre'] ?? 'Sistema' }} el <x-ui.fecha :valor="$registro->completado_en" />.</p>
    </x-ui.alerta>
@elseif ($registro?->motivo_reapertura)
    <x-ui.alerta tipo="advertencia" titulo="Se reabrió">
        <p>{{ $registro->motivo_reapertura }}</p>
    </x-ui.alerta>
@endif
