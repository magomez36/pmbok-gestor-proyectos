{{-- Estado de una solicitud de cambio (spec 008). $estado: App\Models\Enums\EstadoSolicitudCambio. --}}
<x-ui.insignia :tipo="['registrada' => 'neutro', 'en_analisis' => 'informacion', 'aprobada' => 'exito', 'rechazada' => 'error'][$estado->value]">{{ $estado->etiqueta() }}</x-ui.insignia>
