{{--
    Accesos de la fase de Ejecución en el detalle del proyecto (spec 007, FR-024; research D-14; docs/contratos.md §8):
    una tarjeta que lleva al resumen de la ejecución con su estado. La ven quienes pueden ver el proyecto (el gerente
    asignado y el Superadmin, que solo consulta), en todas las fases.
--}}
@can('proyecto.ver', $proyecto)
    @php($resumen = app(App\Services\Ejecucion\ResumenEjecucion::class)->entregables($proyecto))

    <x-ui.acceso-rapido titulo="Ejecución" icono="proyectos" :href="route('ejecucion.resumen', $proyecto)">
        @if ($resumen['completos'] === 0)
            Tareas, horas, costos, incidentes y entregables al cliente.
        @else
            {{ $resumen['completos'] }} de {{ $resumen['total'] }} entregables de la Ejecución completos.
        @endif
    </x-ui.acceso-rapido>
@endcan
