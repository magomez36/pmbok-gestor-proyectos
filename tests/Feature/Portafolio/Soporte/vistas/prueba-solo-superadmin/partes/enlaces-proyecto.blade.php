{{-- Parcial de prueba del punto de extensión del detalle (EnlacesDelProyectoTest): solo pinta algo para quien administra el proyecto. --}}
@can('administrar', $proyecto)
    <x-ui.acceso-rapido titulo="Acceso del Superadmin" icono="usuarios" :href="route('proyectos.edit', $proyecto)">Solo lo ve quien administra el proyecto.</x-ui.acceso-rapido>
@endcan
