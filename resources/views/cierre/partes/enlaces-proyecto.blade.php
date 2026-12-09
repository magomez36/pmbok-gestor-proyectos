{{--
    Accesos de la fase de Cierre en el detalle del proyecto (spec 009, FR-020; research D-14; docs/contratos.md §8): el
    resumen del cierre con su estado y la biblioteca de lecciones del portafolio. Los ven quienes pueden ver el proyecto
    (el gerente asignado y el Superadmin, que solo consulta), en todas las fases.
--}}
@can('proyecto.ver', $proyecto)
    @php($resumen = app(App\Services\Cierre\ResumenCierre::class)->entregables($proyecto))

    <x-ui.acceso-rapido titulo="Cierre del proyecto" icono="proyectos" :href="route('cierre.resumen', $proyecto)">
        @if ($proyecto->estaCerrado())
            Proyecto cerrado y archivado en solo lectura.
        @elseif ($resumen['completos'] === 0)
            Aceptación formal, informe final, lecciones aprendidas y aprobación del cierre.
        @else
            {{ $resumen['completos'] }} de {{ $resumen['total'] }} entregables del Cierre completos.
        @endif
    </x-ui.acceso-rapido>

    <x-ui.acceso-rapido titulo="Biblioteca de lecciones aprendidas" icono="bitacora" :href="route('cierre.biblioteca')">
        Lecciones consolidadas de los proyectos cerrados del portafolio.
    </x-ui.acceso-rapido>
@endcan
