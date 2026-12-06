<?php

/*
 * Check del sistema de diseño en el CI (docs/sistema-de-diseno.md → "Check del CI"):
 * las vistas fuera de resources/views/components no escriben colores a mano.
 */

afterEach(fn () => putenv('GITHUB_ACTIONS'));

function vistasDePrueba(string $caso): string
{
    return base_path("tests/Fixtures/Calidad/vistas/{$caso}");
}

it('termina con 0 si las vistas solo usan tokens e ignora los componentes', function () {
    $this->artisan('calidad:verificar-estilos', ['--ruta' => vistasDePrueba('limpias')])
        ->expectsOutputToContain('Las vistas usan solo los tokens del sistema de diseño.')
        ->assertExitCode(0);
});

it('termina con 1 y lista ruta:línea, motivo y fragmento de cada color escrito a mano', function () {
    $this->artisan('calidad:verificar-estilos', ['--ruta' => vistasDePrueba('con-colores')])
        ->expectsOutputToContain('tests/Fixtures/Calidad/vistas/con-colores/area/index.blade.php:2: clase de la paleta por defecto de Tailwind → bg-blue-700')
        ->expectsOutputToContain('area/index.blade.php:2: clase de la paleta por defecto de Tailwind → text-white')
        ->expectsOutputToContain('area/index.blade.php:3: color hexadecimal → color: #ff0000')
        ->expectsOutputToContain('con-colores/otra.blade.php:2: función de color (rgb, hsl, oklch…) → rgb(')
        ->expectsOutputToContain('4 colores escritos a mano')
        ->doesntExpectOutputToContain('components/marca.blade.php')
        ->assertExitCode(1);
});

it('usa el singular con una sola infracción', function () {
    $directorio = sys_get_temp_dir().'/vistas-'.uniqid();
    mkdir($directorio);
    file_put_contents("{$directorio}/a.blade.php", '<p class="text-black">x</p>');

    $this->artisan('calidad:verificar-estilos', ['--ruta' => $directorio])
        ->expectsOutputToContain('1 color escrito a mano')
        ->assertExitCode(1);
});

it('emite anotaciones de GitHub Actions', function () {
    putenv('GITHUB_ACTIONS=true');

    $this->artisan('calidad:verificar-estilos', ['--ruta' => vistasDePrueba('con-colores')])
        ->expectsOutputToContain('::error file=tests/Fixtures/Calidad/vistas/con-colores/area/index.blade.php,line=2::clase de la paleta por defecto de Tailwind (bg-blue-700)')
        ->assertExitCode(1);
});

it('escribe el resultado en JSON', function () {
    $json = sys_get_temp_dir().'/estilos-'.uniqid().'.json';

    $this->artisan('calidad:verificar-estilos', ['--ruta' => vistasDePrueba('con-colores'), '--json' => $json])->assertExitCode(1);

    $resultado = json_decode((string) file_get_contents($json), true);

    expect($resultado['total'])->toBe(4)
        ->and($resultado['infracciones'][0])->toBe([
            'archivo' => 'tests/Fixtures/Calidad/vistas/con-colores/area/index.blade.php',
            'linea' => 2,
            'tipo' => 'paleta',
            'motivo' => 'clase de la paleta por defecto de Tailwind',
            'fragmento' => 'bg-blue-700',
        ]);
});

it('termina con 2 si el directorio no existe', function () {
    $this->artisan('calidad:verificar-estilos', ['--ruta' => '/no/existe'])
        ->expectsOutputToContain('No existe el directorio de vistas /no/existe.')
        ->assertExitCode(2);
});

it('analiza por defecto resources/views y las vistas del proyecto cumplen el sistema de diseño', function () {
    $this->artisan('calidad:verificar-estilos')
        ->expectsOutputToContain('Las vistas usan solo los tokens del sistema de diseño.')
        ->assertExitCode(0);
});
