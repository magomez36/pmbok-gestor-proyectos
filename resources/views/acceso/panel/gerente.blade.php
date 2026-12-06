{{-- Panel del gerente de proyecto (spec 002, historia 6; FR-031). La 003 lista aquí sus proyectos y la 005 su cuadro de mando. --}}
@extends('layouts.app')

@section('titulo', 'Mis proyectos')

@section('contenido')
    <x-ui.bienvenida seccion="Mis proyectos" :nombre="auth()->user()->name" :rol="auth()->user()->rol->etiqueta()">
        Aquí tendrás tus proyectos asignados y su avance por fases, desde el inicio hasta el cierre.
    </x-ui.bienvenida>

    <section aria-labelledby="titulo-accesos" class="flex flex-col gap-4">
        <h2 id="titulo-accesos" class="text-titulo-seccion font-semibold text-texto">Accesos rápidos</h2>
        <x-ui.accesos-rapidos>
            <x-ui.acceso-rapido titulo="Mis proyectos" icono="proyectos" href="#titulo-proyectos">Tus proyectos asignados y la fase en la que están.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Cuadro de mando" icono="cuadro-de-mando">Costo, plazo y alcance de tus proyectos con su semáforo.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Estado del sistema" icono="estado" :href="route('estado')">Versión, entorno y conexión con la base de datos.</x-ui.acceso-rapido>
        </x-ui.accesos-rapidos>
    </section>

    <div class="grid gap-bloque lg:grid-cols-2">
        <section aria-labelledby="titulo-proyectos" class="flex scroll-mt-4 flex-col gap-4">
            <h2 id="titulo-proyectos" class="text-titulo-seccion font-semibold text-texto">Mis proyectos</h2>
            <x-ui.estado-vacio titulo="Todavía no tienes proyectos asignados." class="flex-1">
                Cuando la PMO te asigne un proyecto aparecerá aquí, y podrás gestionar sus fases desde el inicio hasta el cierre. Si esperas uno, pide a la PMO que te lo asigne.
            </x-ui.estado-vacio>
        </section>

        <section aria-labelledby="titulo-cuadro" class="flex flex-col gap-4">
            <h2 id="titulo-cuadro" class="text-titulo-seccion font-semibold text-texto">Mi cuadro de mando</h2>
            <x-ui.estado-vacio titulo="Tu cuadro de mando aparecerá con tu primer proyecto." class="flex-1">
                Verás el costo, el plazo y el alcance de tus proyectos con un semáforo verde, amarillo o rojo, para saber dónde actuar primero.
            </x-ui.estado-vacio>
        </section>
    </div>
@endsection
