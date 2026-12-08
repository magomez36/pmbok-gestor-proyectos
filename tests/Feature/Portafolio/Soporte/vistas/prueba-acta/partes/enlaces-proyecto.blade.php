{{-- Parcial de prueba del punto de extensión del detalle (EnlacesDelProyectoTest): un acceso con datos del proyecto. --}}
<x-ui.acceso-rapido titulo="Acta de prueba" icono="proyectos" :href="route('proyectos.show', $proyecto).'#acta-de-prueba'">Acta del proyecto {{ $proyecto->codigo }}.</x-ui.acceso-rapido>
