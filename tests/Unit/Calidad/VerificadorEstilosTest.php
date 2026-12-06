<?php

use App\Services\Calidad\InfraccionEstilo;
use App\Services\Calidad\VerificadorEstilos;

/**
 * @return list<array{0: int, 1: string, 2: string}> [línea, tipo, fragmento]
 */
function infracciones(string $contenido): array
{
    return array_map(
        fn (InfraccionEstilo $i) => [$i->linea, $i->tipo, $i->fragmento],
        (new VerificadorEstilos)->analizar($contenido, 'resources/views/x.blade.php'),
    );
}

it('acepta las clases de los tokens del sistema de diseño', function () {
    $vista = <<<'BLADE'
        <div class="bg-superficie text-texto border-borde-control hover:bg-primario-hover focus-visible:outline-foco">
            <p class="text-error bg-semaforo-rojo-suave ring-primario text-titulo-pagina">Hola</p>
            <a href="#contenido" class="text-enlace">Saltar</a>
            <span class="bg-transparent text-current border-transparent">x</span>
        </div>
        BLADE;

    expect(infracciones($vista))->toBe([]);
});

it('detecta las clases de la paleta por defecto de Tailwind, con variantes y opacidad', function (string $clase) {
    expect(infracciones("<p class=\"p-4 {$clase} font-bold\">x</p>"))->toBe([[1, InfraccionEstilo::PALETA, $clase]]);
})->with([
    'fondo' => ['bg-blue-700'],
    'texto blanco' => ['text-white'],
    'negro' => ['bg-black'],
    'con variante' => ['hover:bg-slate-100'],
    'con varias variantes' => ['sm:focus-visible:outline-red-800'],
    'borde de un lado' => ['border-x-gray-300'],
    'opacidad' => ['bg-emerald-500/50'],
    'tono 50' => ['bg-amber-50'],
    'tono 950' => ['text-zinc-950'],
    'anillo' => ['ring-offset-sky-200'],
    'degradado' => ['from-indigo-600'],
    'paleta nueva de Tailwind 4.2' => ['text-mauve-600'],
    'variante con selector' => ['[&_td]:text-gray-700'],
]);

it('detecta las clases de la paleta dentro de PHP y en cualquier línea', function () {
    $vista = "<p>a</p>\n@php(\$c = \$ok ? 'text-green-800' : 'text-red-800')\n";

    expect(infracciones($vista))->toBe([
        [2, InfraccionEstilo::PALETA, 'text-green-800'],
        [2, InfraccionEstilo::PALETA, 'text-red-800'],
    ]);
});

it('detecta colores hexadecimales en valores arbitrarios, estilos y atributos SVG', function (string $vista, string $fragmento) {
    expect(infracciones($vista))->toBe([[1, InfraccionEstilo::HEXADECIMAL, $fragmento]]);
})->with([
    'valor arbitrario' => ['<p class="bg-[#1d4ed8]">x</p>', '[#1d4ed8'],
    'propiedad arbitraria' => ['<p class="[color:#fff]">x</p>', 'color:#fff'],
    'atributo style' => ['<p style="color: #FF0000">x</p>', 'color: #FF0000'],
    'style sin espacios' => ['<p style="background:#abc">x</p>', 'background:#abc'],
    'borde con varios valores' => ['<p style="border: 1px solid #00000080">x</p>', 'border: 1px solid #00000080'],
    'variable CSS' => ['<p style="--marca: #123456">x</p>', '--marca: #123456'],
    'relleno SVG' => ['<circle fill="#000" r="2" />', 'fill="#000'],
]);

it('no confunde los enlaces a fragmentos ni los números con colores hexadecimales', function () {
    $vista = <<<'BLADE'
        <a href="#bad">Ir</a> <a href="{{ url('/') }}#fecha">Ir</a> <a href="#campo-email">Campo</a>
        <p>Pedido: #123 · Nota #abc</p>
        BLADE;

    expect(infracciones($vista))->toBe([]);
});

it('detecta las funciones de color', function (string $vista, string $fragmento) {
    expect(infracciones($vista))->toBe([[1, InfraccionEstilo::FUNCION, $fragmento]]);
})->with([
    'rgb' => ['<p style="color: rgb(0 0 0)">x</p>', 'rgb('],
    'rgba sin espacio' => ['<p style="color:rgba(0,0,0,.5)">x</p>', 'rgba('],
    'hsl en clase' => ['<p class="bg-[hsl(220_90%_50%)]">x</p>', 'hsl('],
    'oklch' => ['<p style="fill: oklch(0.5 0.2 250)">x</p>', 'oklch('],
]);

it('no confunde las llamadas a métodos o funciones de PHP con funciones de color', function () {
    expect(infracciones('<p>{{ $estado->color() }} {{ Semaforo::rgb($x) }} {{ $this->lab($y) }} {{ mi_color($z) }}</p>'))->toBe([]);
});

it('detecta los colores con nombre en declaraciones CSS', function (string $vista, string $fragmento) {
    expect(infracciones($vista))->toBe([[1, InfraccionEstilo::NOMBRE, $fragmento]]);
})->with([
    'color' => ['<p style="color: red">x</p>', 'color: red'],
    'fondo' => ['<p style="background:White">x</p>', 'background:White'],
    'borde' => ['<p style="border: 1px solid navy">x</p>', 'border: 1px solid navy'],
    'propiedad arbitraria' => ['<p class="[background-color:tomato]">x</p>', 'background-color:tomato'],
]);

it('acepta las palabras clave que no son colores de la paleta y los tokens en CSS', function () {
    $vista = '<p style="color: currentColor; background: transparent; border-color: var(--color-borde); width: 40%">El color: rojo</p>';

    expect(infracciones($vista))->toBe([]);
});

it('no analiza los comentarios de Blade y conserva los números de línea', function () {
    $vista = "{{-- Antes: bg-blue-700\n y text-white --}}\n<p class=\"text-red-800\">x</p>";

    expect(infracciones($vista))->toBe([[3, InfraccionEstilo::PALETA, 'text-red-800']]);
});

it('ordena las infracciones por línea', function () {
    $vista = "<p style=\"color: #fff\">a</p>\n<p class=\"bg-blue-50\">b</p>\n<p style=\"color: red\">c</p>";

    expect(array_column(infracciones($vista), 0))->toBe([1, 2, 3]);
});

it('describe cada infracción y la convierte en un array', function () {
    $infraccion = new InfraccionEstilo('resources/views/a.blade.php', 3, InfraccionEstilo::PALETA, 'bg-blue-700');

    expect($infraccion->motivo())->toBe('clase de la paleta por defecto de Tailwind')
        ->and($infraccion->toArray())->toBe([
            'archivo' => 'resources/views/a.blade.php',
            'linea' => 3,
            'tipo' => 'paleta',
            'motivo' => 'clase de la paleta por defecto de Tailwind',
            'fragmento' => 'bg-blue-700',
        ])
        ->and((new InfraccionEstilo('a', 1, 'otro', 'x'))->motivo())->toBe('otro');
});
