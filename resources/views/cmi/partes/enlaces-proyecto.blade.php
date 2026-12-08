{{-- Acceso al cuadro de mando en el detalle del proyecto (spec 010; docs/contratos.md §8). --}}
@can('proyecto.ver', $proyecto)
    <x-ui.acceso-rapido titulo="Cuadro de mando" icono="cuadro-de-mando" :href="route('cmi.proyecto', $proyecto)">Salud, indicadores de las cuatro perspectivas y su tendencia.</x-ui.acceso-rapido>
@endcan
