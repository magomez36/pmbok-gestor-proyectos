{{--
    Accesos de Seguimiento y control en el detalle del proyecto (spec 008, research D-14; docs/contratos.md §8). Los ven el
    gerente asignado y el Superadmin, en todas las fases: cada pantalla explica qué falta si todavía no tiene datos.
--}}
@can('proyecto.ver', $proyecto)
    <x-ui.acceso-rapido titulo="Valor ganado" icono="estado" :href="route('control.valor-ganado.show', $proyecto)">Avance y costo frente a las líneas base, con su semáforo.</x-ui.acceso-rapido>
    <x-ui.acceso-rapido titulo="Solicitudes de cambio" icono="bitacora" :href="route('control.cambios.index', $proyecto)">Registro, análisis de impacto y decisión de cada cambio.</x-ui.acceso-rapido>
    <x-ui.acceso-rapido titulo="Líneas base" icono="portafolio" :href="route('control.lineas-base.index', $proyecto)">Alcance, cronograma y costo aprobados, con sus versiones.</x-ui.acceso-rapido>
    <x-ui.acceso-rapido titulo="Seguimiento de riesgos" icono="estado" :href="route('control.riesgos.index', $proyecto)">Estado de cada riesgo y su última revisión.</x-ui.acceso-rapido>
    <x-ui.acceso-rapido titulo="Lecciones aprendidas" icono="bitacora" :href="route('control.lecciones.index', $proyecto)">Lo que funcionó y lo que hay que mejorar.</x-ui.acceso-rapido>
@endcan
