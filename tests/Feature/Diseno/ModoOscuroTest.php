<?php

/*
 * Modo oscuro del sistema de diseño (docs/sistema-de-diseno.md → "Modo oscuro"):
 * cada token tiene valor claro y oscuro con contraste AA en los dos modos, el layout sigue al sistema operativo
 * sin parpadeo y el encabezado lleva un botón de tema (sol / luna) que por defecto sigue al sistema.
 */

use App\Models\User;
use Illuminate\Support\Facades\Blade;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

/**
 * Valores claro y oscuro de cada token, leídos de resources/css/app.css.
 *
 * @return array<string, array{claro: string, oscuro: string}>
 */
function tokensDeColor(): array
{
    $css = (string) file_get_contents(resource_path('css/app.css'));
    preg_match_all('/--(claro|oscuro)-([a-z-]+):\s*(#[0-9a-f]{6});/', $css, $coincidencias, PREG_SET_ORDER);

    $tokens = [];
    foreach ($coincidencias as [, $modo, $nombre, $valor]) {
        $tokens[$nombre][$modo] = $valor;
    }

    return $tokens;
}

function luminancia(string $hex): float
{
    $canal = function (string $par): float {
        $v = hexdec($par) / 255;

        return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
    };

    return 0.2126 * $canal(substr($hex, 1, 2)) + 0.7152 * $canal(substr($hex, 3, 2)) + 0.0722 * $canal(substr($hex, 5, 2));
}

function contraste(string $a, string $b): float
{
    [$claro, $oscuro] = [max(luminancia($a), luminancia($b)), min(luminancia($a), luminancia($b))];

    return ($claro + 0.05) / ($oscuro + 0.05);
}

it('define un valor claro y otro oscuro para cada token de color, y el token usa light-dark()', function () {
    $tokens = tokensDeColor();
    $css = (string) file_get_contents(resource_path('css/app.css'));

    expect($tokens)->toHaveCount(31);
    foreach ($tokens as $nombre => $valores) {
        expect($valores)->toHaveKeys(['claro', 'oscuro'])
            ->and($css)->toContain("--color-{$nombre}: light-dark(var(--claro-{$nombre}), var(--oscuro-{$nombre}));");
    }
});

it('cumple el contraste WCAG 2.2 AA en las parejas que usan los componentes, en los dos modos', function () {
    $tokens = tokensDeColor();
    $fondos = ['fondo', 'superficie', 'superficie-alterna'];
    $pares = [];
    foreach (['texto', 'texto-secundario', 'enlace', 'primario', 'error', 'exito', 'advertencia', 'informacion'] as $texto) {
        foreach ($fondos as $fondo) {
            $pares[] = [$texto, $fondo, 4.5];
        }
    }
    foreach (['borde-control', 'foco', 'semaforo-verde', 'semaforo-amarillo', 'semaforo-rojo'] as $grafico) {
        foreach ($fondos as $fondo) {
            $pares[] = [$grafico, $fondo, 3.0];
        }
    }
    foreach (['primario', 'primario-hover', 'error', 'error-hover'] as $relleno) {
        $pares[] = ['texto-invertido', $relleno, 4.5];
    }
    foreach (['exito', 'advertencia', 'error', 'informacion'] as $estado) {
        $pares[] = [$estado, "{$estado}-suave", 4.5];
        $pares[] = ['texto', "{$estado}-suave", 4.5];
    }
    foreach (['texto', 'texto-secundario', 'primario', 'enlace'] as $texto) {
        $pares[] = [$texto, 'primario-suave', 4.5];
    }
    foreach (['verde', 'amarillo', 'rojo'] as $color) {
        $pares[] = ["semaforo-{$color}-texto", "semaforo-{$color}-suave", 4.5];
        $pares[] = ["semaforo-{$color}", "semaforo-{$color}-suave", 3.0];
    }

    $fallos = [];
    foreach (['claro', 'oscuro'] as $modo) {
        foreach ($pares as [$delante, $detras, $minimo]) {
            $ratio = contraste($tokens[$delante][$modo], $tokens[$detras][$modo]);
            if ($ratio < $minimo) {
                $fallos[] = sprintf('%s: %s sobre %s = %.2f:1 (mínimo %.1f:1)', $modo, $delante, $detras, $ratio, $minimo);
            }
        }
    }

    expect($fallos)->toBe([]);
});

it('sigue al sistema operativo y aplica la elección guardada antes del CSS, sin parpadeo', function () {
    $html = $this->get(route('login'))->assertOk()->getContent();

    $meta = strpos($html, '<meta name="color-scheme" content="light dark">');
    $script = strpos($html, "localStorage.getItem('esquema-color')");
    $css = strpos($html, 'rel="stylesheet"');

    expect($meta)->not->toBeFalse()
        ->and($script)->toBeGreaterThan($meta)
        ->and($css)->toBeGreaterThan($script);
});

it('pinta en el encabezado el botón de tema: luna en modo claro y sol en modo oscuro, con aria-label, también sin sesión', function () {
    $invitado = $this->get(route('login'))->getContent();
    $conSesion = $this->actingAs(User::factory()->gerente()->create())->get('/')->getContent();
    $luna = Blade::render('<x-ui.icono nombre="luna" class="size-5" />');
    $sol = Blade::render('<x-ui.icono nombre="sol" class="size-5" />');

    foreach ([$invitado, $conSesion] as $html) {
        expect($html)->toMatch('/<button type="button" id="boton-tema" data-boton-tema aria-label="[^"]+"/')
            ->and(substr_count($html, 'data-boton-tema'))->toBe(1)
            ->and($html)->toContain('<span data-tema-visible="claro">'.$luna.'</span>')
            ->and($html)->toContain('<span data-tema-visible="oscuro">'.$sol.'</span>');
    }
});

it('el botón de tema va después de la sesión, en el extremo derecho del encabezado', function () {
    $html = $this->actingAs(User::factory()->gerente()->create())->get('/')->getContent();

    expect(strpos($html, 'data-boton-tema'))->toBeGreaterThan(strpos($html, 'Cerrar sesión'))
        ->and(strpos($html, 'data-boton-tema'))->toBeLessThan(strpos($html, 'aria-label="Principal"'));
});

it('el icono del modo activo lo decide el CSS sin JavaScript y el botón se oculta si no hay JavaScript', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain(":root:not([data-js]) [data-boton-tema] {\n        display: none !important;")
        ->and($css)->toContain("[data-tema-visible='oscuro'] {\n        display: none;")
        ->and($css)->toContain(":where(:root:has(> head > meta[name='color-scheme'][content='dark'])) [data-tema-visible='claro'] {\n        display: none;")
        ->and($css)->toContain("@media (prefers-color-scheme: dark) {\n        :where(:root:not(:has(> head > meta[name='color-scheme'][content='light']))) [data-tema-visible='claro'] {\n            display: none;")
        ->and($css)->toContain("[data-modo='oscuro'] [data-tema-visible='claro'] {\n        display: none;");
});

it('respeta la elección guardada también en la página de error 500, que no usa el layout', function () {
    $html = view('errors.500')->render();

    expect($html)->toContain('<meta name="color-scheme" content="light dark">')
        ->and($html)->toContain("localStorage.getItem('esquema-color')");
});

it('el botón de tema se puede reutilizar con otro id', function () {
    expect(Blade::render('<x-ui.boton-tema id="otro" />'))->toContain('<button type="button" id="otro" data-boton-tema');
});

it('el aria-label y el title dicen la acción y se actualizan al cambiar el tema o el sistema', function () {
    $js = file_get_contents(resource_path('js/tema.js'));

    expect($js)->toContain("modoEn(boton) === 'oscuro' ? 'Activar modo claro' : 'Activar modo oscuro'")
        ->and($js)->toContain("document.addEventListener('tema:cambio', () => rotular(botones));")
        ->and($js)->toContain("sistemaOscuro.addEventListener('change', avisar);");
});
