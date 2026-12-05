<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuración de Pest
|--------------------------------------------------------------------------
|
| Los tests de Feature usan la aplicación Laravel completa (Tests\TestCase).
| Los tests Unit también la usan cuando necesitan el contenedor o la
| configuración; los que no, siguen siendo rápidos porque no tocan la base
| de datos.
|
*/

pest()->extend(TestCase::class)->in('Feature', 'Unit');
