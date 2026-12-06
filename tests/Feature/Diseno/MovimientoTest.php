<?php

/*
 * Movimiento del sistema de diseño (docs/sistema-de-diseno.md → "Movimiento"): ninguna animación pasa de 300 ms
 * ni bloquea la interacción (salvo el aro de carga, que gira mientras dura), todo respeta prefers-reduced-motion
 * y el cambio de tema con View Transitions tiene alternativa sin soporte y con movimiento reducido.
 */

function hojaDeEstilos(): string
{
    return (string) file_get_contents(resource_path('css/app.css'));
}

/** Bloques @media (prefers-reduced-motion: …) de app.css, con su contenido (llaves equilibradas). */
function bloquesDeMovimiento(string $preferencia): string
{
    $css = hojaDeEstilos();
    $bloques = '';
    $desde = 0;
    while (($inicio = strpos($css, "@media (prefers-reduced-motion: {$preferencia})", $desde)) !== false) {
        $nivel = 0;
        for ($i = strpos($css, '{', $inicio); $i < strlen($css); $i++) {
            $nivel += $css[$i] === '{' ? 1 : ($css[$i] === '}' ? -1 : 0);
            if ($nivel === 0) {
                break;
            }
        }
        $bloques .= substr($css, $inicio, $i - $inicio + 1)."\n";
        $desde = $i;
    }

    return $bloques;
}

it('ninguna duración pasa de 300 ms, salvo la vuelta del aro de carga, que se repite mientras dura', function () {
    preg_match_all('/(\d+)ms/', hojaDeEstilos(), $duraciones);
    $largas = array_values(array_filter($duraciones[1], fn (string $ms): bool => (int) $ms > 300));

    expect($largas)->toBe(['700'])
        ->and(hojaDeEstilos())->toContain('animation: girar 700ms linear infinite;')
        ->and(hojaDeEstilos())->toContain('--duracion-aparicion: 240ms;')
        // aparición + el mayor retraso del escalonado ≤ 300 ms
        ->and(hojaDeEstilos())->toContain("#contenido > :nth-child(n + 5) {\n            animation-delay: 60ms;");
});

it('sin movimiento reducido hay transiciones, escalonado, giro del aro y del icono de tema', function () {
    $normal = bloquesDeMovimiento('no-preference');

    expect($normal)->toContain('transition-duration: var(--duracion-base);')
        ->toContain('animation: aparecer var(--duracion-aparicion) var(--ease-salida) backwards;')
        ->toContain('animation: girar 700ms linear infinite;')
        ->toContain('@starting-style')
        ->toContain('animation: none;');
});

it('con movimiento reducido no hay desplazamientos, escalas ni giros: solo fundidos de opacidad', function () {
    $reducido = bloquesDeMovimiento('reduce');

    expect($reducido)->toContain('animation: fundido 150ms ease-out backwards;')
        ->toContain('animation-duration: 200ms;')
        ->not->toMatch('/translate|scale|rotate|girar|aparecer|transition:|transition-(property|duration)|clip-path/');
    expect(hojaDeEstilos())->toMatch('/@keyframes fundido \\{\\s*from \\{\\s*opacity: 0;\\s*\\}\\s*\\}/');

    // Las transiciones y el pulsado de los componentes solo se aplican sin movimiento reducido.
    $boton = (string) file_get_contents(resource_path('views/components/formulario/boton.blade.php'));
    expect($boton)->toContain('motion-safe:active:scale-[.97]')
        ->and($boton)->not->toMatch('/(?<!motion-safe:)active:scale/')
        ->and(hojaDeEstilos())->toMatch('/@utility transicion-suave \{\s*@media \(prefers-reduced-motion: no-preference\)/');
});

it('el cambio de tema en círculo cambia al instante sin View Transitions y no pierde los clics', function () {
    $tema = (string) file_get_contents(resource_path('js/tema.js'));

    expect($tema)->toContain("if (typeof document.startViewTransition !== 'function') {\n        cambio();\n        return;")
        ->and($tema)->toContain("} catch {\n        cambio();\n        return;")
        ->and($tema)->toContain("if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {\n        return;")
        ->and($tema)->toContain("pseudoElement: '::view-transition-new(root)'")
        ->and($tema)->toContain('.catch(() => {});')
        // Un clic durante la transición la termina y se reenvía al elemento de ese punto: no se pierde.
        ->and($tema)->toContain('transicion.skipTransition();')
        ->and($tema)->toContain('document.elementFromPoint(evento.clientX, evento.clientY)')
        // La duración se lee de --duracion-tema, que llega minificada (".3s").
        ->and($tema)->toContain("valor.endsWith('ms') ? Number.parseFloat(valor) : Number.parseFloat(valor) * 1000")
        ->and(hojaDeEstilos())->toContain("::view-transition {\n    pointer-events: none;");
});

it('el botón que envía un formulario POST pasa a cargando, evita el doble envío y se limpia al volver atrás', function () {
    $botones = (string) file_get_contents(resource_path('js/botones.js'));

    expect($botones)->toContain("formulario.method !== 'post'")
        ->and($botones)->toContain("boton.setAttribute('aria-busy', 'true');")
        ->and($botones)->toContain('evento.preventDefault();')
        ->and($botones)->toContain('evento.persisted')
        ->and((string) file_get_contents(resource_path('js/app.js')))->toContain('iniciarCargaDeBotones();');
});
