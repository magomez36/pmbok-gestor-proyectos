{{--
    Aviso de modo lectura con el motivo (spec 006, FR-001, FR-028; research D-07). Si la planificación está aprobada,
    enlaza con las solicitudes de cambio y el historial de líneas base de la spec 008.
--}}
<x-ui.alerta titulo="Solo lectura">
    <p>{{ $motivo }}</p>
    @if ($motivo === App\Services\Planificacion\ReglasPlanificacion::MENSAJE_APROBADA)
        <p class="mt-2">
            <x-ui.enlace :href="route('control.cambios.index', $proyecto)">Solicitudes de cambio</x-ui.enlace>
            ·
            <x-ui.enlace :href="route('control.lineas-base.index', $proyecto)">Historial de líneas base</x-ui.enlace>
        </p>
    @endif
</x-ui.alerta>
