{{-- Panel del Superadmin (spec 002, historia 6; FR-031). La 003 añade el portafolio (FR-025; research D-19) y la 005 el cuadro de mando. --}}
@extends('layouts.app')

@section('titulo', 'Panel de la PMO')

@section('contenido')
    <x-ui.bienvenida seccion="Panel de la PMO" :nombre="auth()->user()->name" :rol="auth()->user()->rol->etiqueta()">
        Desde aquí sigues el portafolio de proyectos, gestionas las cuentas del equipo y revisas la bitácora.
    </x-ui.bienvenida>

    <section aria-labelledby="titulo-accesos" class="flex flex-col gap-4">
        <h2 id="titulo-accesos" class="text-titulo-seccion font-semibold text-texto">Accesos rápidos</h2>
        <x-ui.accesos-rapidos>
            <x-ui.acceso-rapido titulo="Usuarios" icono="usuarios" :href="route('usuarios.index')">Crea cuentas, asigna roles y desactiva accesos.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Bitácora" icono="bitacora" :href="route('auditoria.index')">Consulta quién hizo qué y cuándo.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Estado del sistema" icono="estado" :href="route('estado')">Versión, entorno y conexión con la base de datos.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Portafolio" icono="portafolio" :href="route('proyectos.index')">Crea proyectos, asígnales un gerente y sigue su fase.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Entregables por fase" icono="proyectos" :href="route('entregables.index')">Qué debe completar cada proyecto para pasar de fase.</x-ui.acceso-rapido>
            <x-ui.acceso-rapido titulo="Cuadro de mando" icono="cuadro-de-mando">Costo, plazo y alcance de todos los proyectos.</x-ui.acceso-rapido>
        </x-ui.accesos-rapidos>
    </section>

    <div class="grid gap-bloque lg:grid-cols-3">
        <section aria-labelledby="titulo-portafolio" class="flex flex-col gap-4 lg:col-span-2">
            <h2 id="titulo-portafolio" class="text-titulo-seccion font-semibold text-texto">Portafolio de proyectos</h2>
            @if (array_sum($porFase) + $cerrados === 0)
                <x-ui.estado-vacio titulo="Todavía no hay proyectos en el portafolio." class="flex-1">
                    Aquí verás cuántos proyectos hay en cada fase y cuáles cambiaron de fase hace poco. Crea el primero y asígnale un gerente: empezará en la fase Inicio.
                    <x-slot:acciones>
                        <x-formulario.boton :href="route('proyectos.create')">Nuevo proyecto</x-formulario.boton>
                    </x-slot:acciones>
                </x-ui.estado-vacio>
            @else
                <x-ui.indicadores>
                    @foreach ($porFase as $fase => $cuantos)
                        <x-ui.indicador :etiqueta="App\Models\Enums\Fase::from($fase)->etiqueta()" :valor="$cuantos" />
                    @endforeach
                    <x-ui.indicador etiqueta="Cerrados" :valor="$cerrados" />
                </x-ui.indicadores>

                <x-ui.tabla id="cambios-recientes" titulo="Cambios de fase recientes, del más reciente al más antiguo">
                    <x-slot:cabecera>
                        <th scope="col">Proyecto</th>
                        <th scope="col">Fase actual</th>
                        <th scope="col">Gerente</th>
                        <th scope="col">Desde</th>
                    </x-slot:cabecera>
                    @foreach ($recientes as $proyecto)
                        <tr>
                            <th scope="row"><x-ui.enlace :href="route('proyectos.show', $proyecto)">{{ $proyecto->descripcionCorta() }}</x-ui.enlace></th>
                            <td>{{ $proyecto->estaCerrado() ? 'Cerrado' : $proyecto->fase->etiqueta() }}</td>
                            <td>{{ $proyecto->gerente?->name ?? 'Sin gerente' }}</td>
                            <td><x-ui.fecha :valor="App\Services\Portafolio\ResumenPortafolio::ultimoCambio($proyecto)" formato="fecha" /></td>
                        </tr>
                    @endforeach
                </x-ui.tabla>
                <p><x-ui.enlace :href="route('proyectos.index')">Ver todo el portafolio</x-ui.enlace></p>
            @endif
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
