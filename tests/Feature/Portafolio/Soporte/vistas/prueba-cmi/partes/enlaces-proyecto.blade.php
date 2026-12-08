{{-- Parcial de prueba del punto de extensión del detalle (EnlacesDelProyectoTest): un área con dos accesos. --}}
<x-ui.acceso-rapido titulo="Panel de prueba" icono="cuadro-de-mando" :href="route('proyectos.show', $proyecto).'#panel-de-prueba'">Indicadores de prueba.</x-ui.acceso-rapido>
<x-ui.acceso-rapido titulo="Seguimiento de prueba" icono="estado" :href="route('proyectos.show', $proyecto).'#seguimiento-de-prueba'">Seguimiento de prueba.</x-ui.acceso-rapido>
