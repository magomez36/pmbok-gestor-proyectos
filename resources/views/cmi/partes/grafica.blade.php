{{--
    Gráfica de barras de una tabla de la misma página (spec 005, FR-013; research D-08): resources/js/cmi/graficas.js
    lee las etiquetas y los valores de la tabla `tabla`, la dibuja y la muestra. Es decorativa: la tabla tiene los datos.
    filas: cuántas barras tendrá, para reservar el alto.
--}}
<div data-grafica-cmi data-tabla="{{ $tabla }}" hidden class="rounded-tarjeta border border-borde bg-superficie p-4 shadow-tarjeta">
    <div class="relative" style="height: {{ 3 + 2.5 * $filas }}rem"><canvas aria-hidden="true"></canvas></div>
</div>
