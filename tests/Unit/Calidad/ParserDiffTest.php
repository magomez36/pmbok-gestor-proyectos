<?php

use App\Services\Calidad\LineaAnadida;
use App\Services\Calidad\ParserDiff;
use Tests\Support\DiffsDePrueba;

function anadidas(string $diff): array
{
    return array_map(
        fn (LineaAnadida $l) => [$l->archivo, $l->linea, $l->texto],
        (new ParserDiff)->lineasAnadidas($diff),
    );
}

it('devuelve solo las líneas añadidas con su número en el archivo nuevo', function () {
    $diff = DiffsDePrueba::archivo('app/Uno.php', [' contexto', '-borrada', '+nueva A', ' contexto', '+nueva B'], 10);

    expect(anadidas($diff))->toBe([
        ['app/Uno.php', 11, 'nueva A'],
        ['app/Uno.php', 13, 'nueva B'],
    ]);
});

it('ignora las cabeceras +++ y --- y las líneas sin salto final', function () {
    $diff = DiffsDePrueba::archivo('app/Uno.php', ['+hola', '\\ No newline at end of file']);

    expect(anadidas($diff))->toBe([['app/Uno.php', 1, 'hola']]);
});

it('trata como contenido una línea añadida que empieza por ++', function () {
    $diff = DiffsDePrueba::archivo('app/Uno.php', ['+++ contador']);

    expect(anadidas($diff))->toBe([['app/Uno.php', 1, '++ contador']]);
});

it('recorre varios archivos y varios hunks', function () {
    $diff = DiffsDePrueba::archivo('app/Uno.php', ['+a'], 1)
        ."@@ -20,0 +21,2 @@\n+b\n+c\n"
        .DiffsDePrueba::archivoNuevo('tests/Dos.php', 'x', 'y');

    expect(anadidas($diff))->toBe([
        ['app/Uno.php', 1, 'a'],
        ['app/Uno.php', 21, 'b'],
        ['app/Uno.php', 22, 'c'],
        ['tests/Dos.php', 1, 'x'],
        ['tests/Dos.php', 2, 'y'],
    ]);
});

it('usa la ruta nueva en un renombrado y no devuelve nada de un archivo borrado', function () {
    $diff = DiffsDePrueba::renombrado('app/Viejo.php', 'app/Nuevo.php', 'linea')
        .DiffsDePrueba::archivoBorrado('app/Borrado.php', 'a', 'b');

    expect(anadidas($diff))->toBe([['app/Nuevo.php', 4, 'linea']]);
});

it('quita las comillas y decodifica los escapes de git en rutas no ASCII', function () {
    $diff = implode("\n", [
        'diff --git "a/docs/dise\\303\\261o.md" "b/docs/dise\\303\\261o.md"',
        '--- "a/docs/dise\\303\\261o.md"',
        '+++ "b/docs/dise\\303\\261o.md"',
        '@@ -1,0 +1 @@',
        '+hola',
    ])."\n";

    expect(anadidas($diff))->toBe([['docs/diseño.md', 1, 'hola']]);
});

it('acepta un diff vacío', function () {
    expect(anadidas(''))->toBe([]);
});

it('rechaza un diff con una cabecera de hunk ilegible', function () {
    (new ParserDiff)->lineasAnadidas("diff --git a/x b/x\n--- a/x\n+++ b/x\n@@ roto @@\n+a\n");
})->throws(InvalidArgumentException::class);

it('rechaza un diff sin cabeceras de archivo', function () {
    (new ParserDiff)->lineasAnadidas("esto no es un diff\n");
})->throws(InvalidArgumentException::class);
