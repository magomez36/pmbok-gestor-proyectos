<?php

/*
|--------------------------------------------------------------------------
| Rutas web
|--------------------------------------------------------------------------
|
| Este archivo pertenece a la spec 001 y no se edita en las demás specs.
| Cada spec define sus rutas en su propio archivo dentro de routes/web/
| (por ejemplo, routes/web/inicio.php). Aquí solo se cargan, en orden
| alfabético, para evitar conflictos entre ramas paralelas (D-20).
|
*/

$archivos = glob(__DIR__.'/web/*.php') ?: [];
sort($archivos);

foreach ($archivos as $archivo) {
    require $archivo;
}
