{{--
    Resumen de salud para la portada de cada rol (spec 005, FR-016; research D-11). Lo incluyen las dos vistas de
    acceso/panel dentro de su sección "Cuadro de mando".
--}}
@inject('cuadro', App\Services\Cmi\CuadroDeMando::class)
@php($resumen = $cuadro->para(auth()->user()))

@if ($resumen->fichas !== [])
    <x-ui.indicadores>
        @include('cmi.partes.por-salud')
    </x-ui.indicadores>
    <p><x-ui.enlace :href="route('cmi.index')">Ver el cuadro de mando completo</x-ui.enlace></p>
@elseif (auth()->user()->esSuperadmin())
    <x-ui.estado-vacio titulo="El cuadro de mando aún no tiene datos.">
        Mostrará cuántos proyectos van bien y cuáles necesitan atención, con un semáforo verde, amarillo o rojo. Se llenará solo cuando crees el primer proyecto.
    </x-ui.estado-vacio>
@else
    <x-ui.estado-vacio titulo="Tu cuadro de mando aparecerá con tu primer proyecto." class="flex-1">
        Verás la fase, los entregables y la salud de tus proyectos con un semáforo verde, amarillo o rojo, para saber dónde actuar primero.
    </x-ui.estado-vacio>
@endif
