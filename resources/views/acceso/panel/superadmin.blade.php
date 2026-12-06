{{-- Panel del Superadmin (spec 002, historia 6; FR-031). La 003 y siguientes añaden el portafolio y su cuadro de mando. --}}
@extends('layouts.app')

@section('titulo', 'Panel de la PMO')

@section('contenido')
    <x-ui.bienvenida seccion="Panel de la PMO" :nombre="auth()->user()->name" :rol="auth()->user()->rol->etiqueta()">
        Desde aquí gestionas las cuentas del equipo, revisas la bitácora y, muy pronto, el portafolio de proyectos.
    </x-ui.bienvenida>

    <section aria-labelledby="titulo-accesos" class="flex flex-col gap-4">
        <h2 id="titulo-accesos" class="text-titulo-seccion font-semibold text-texto">Accesos rápidos</h2>
        <x-ui.accesos-rapidos>
            <x-ui.acceso-rapido titulo="Usuarios" icono="usuarios" :href="route('usuarios.index')">Crea cuentas, asigna roles y desactiva accesos.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Bitácora" icono="bitacora" :href="route('auditoria.index')">Consulta quién hizo qué y cuándo.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Estado del sistema" icono="estado" :href="route('estado')">Versión, entorno y conexión con la base de datos.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Portafolio" icono="portafolio">Crearás proyectos y les asignarás un gerente.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Cuadro de mando" icono="cuadro-de-mando">Costo, plazo y alcance de todos los proyectos.</x-ui.acceso-rapido>
        </x-ui.accesos-rapidos>
    </section>

    <div class="grid gap-bloque lg:grid-cols-3">
        <section aria-labelledby="titulo-portafolio" class="flex flex-col gap-4 lg:col-span-2">
            <h2 id="titulo-portafolio" class="text-titulo-seccion font-semibold text-texto">Portafolio de proyectos</h2>
            <x-ui.estado-vacio titulo="Todavía no hay proyectos en el portafolio." class="flex-1">
                Aquí verás todos los proyectos de la organización, su gerente y la fase en la que están. La creación de proyectos llega en la próxima versión; mientras tanto, crea las cuentas de los gerentes que los dirigirán.
                <x-slot:acciones>
                    <x-formulario.boton variante="secundario" :href="route('usuarios.create')">Crear una cuenta de gerente</x-formulario.boton>
                </x-slot:acciones>
            </x-ui.estado-vacio>
        </section>

        <section aria-labelledby="titulo-usuarios" class="flex flex-col gap-4">
            <h2 id="titulo-usuarios" class="text-titulo-seccion font-semibold text-texto">Usuarios activos por rol</h2>
            <x-ui.indicadores>
                @foreach ($roles as $rol)
                    <x-ui.indicador :etiqueta="$rol->etiqueta()" :valor="$activosPorRol[$rol->value] ?? 0" />
                @endforeach
            </x-ui.indicadores>
        </section>
    </div>

    <section aria-labelledby="titulo-cuadro" class="flex flex-col gap-4">
        <h2 id="titulo-cuadro" class="text-titulo-seccion font-semibold text-texto">Cuadro de mando del portafolio</h2>
        <x-ui.estado-vacio titulo="El cuadro de mando aún no tiene datos.">
            Mostrará el costo, el plazo y el alcance de cada proyecto con un semáforo verde, amarillo o rojo. Se llenará solo cuando los proyectos registren su avance: por ahora no tienes que hacer nada.
        </x-ui.estado-vacio>
    </section>
@endsection
