{{--
    Accesos de la fase de Planificación en el detalle del proyecto (spec 006, FR-032; research D-17; docs/contratos.md §8):
    una tarjeta que lleva al resumen de la planificación con su estado. La ven quienes pueden ver el proyecto (el gerente
    asignado y el Superadmin, que solo consulta), en todas las fases.
--}}
@can('proyecto.ver', $proyecto)
    @php($resumen = app(App\Services\Planificacion\ResumenPlanificacion::class)->para($proyecto, false))

    <x-ui.acceso-rapido titulo="Planificación" icono="proyectos" :href="route('planificacion.resumen', $proyecto)">
        @if ($resumen['aprobadaEn'] !== null)
            Líneas base aprobadas el <x-ui.fecha :valor="$resumen['aprobadaEn']" formato="fecha" />.
        @elseif ($resumen['completos'] === 0)
            Enfoque, alcance, cronograma, presupuesto, equipo, riesgos y líneas base.
        @else
            {{ $resumen['completos'] }} de {{ $resumen['total'] }} entregables de la Planificación completos.
        @endif
    </x-ui.acceso-rapido>
@endcan
