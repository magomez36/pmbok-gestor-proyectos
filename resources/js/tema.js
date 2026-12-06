/*
 * Modo claro u oscuro (docs/sistema-de-diseno.md → "Modo oscuro"; Modern Web Guidance, "dark-mode-toggle").
 *
 * El modo vive en <meta name="color-scheme">: "light dark" sigue al sistema operativo; "light" y "dark" fijan uno.
 * El CSS traslada ese valor a color-scheme y los tokens (light-dark()) cambian solos. La elección se guarda en
 * localStorage ("esquema-color"); sin valor guardado se sigue al sistema. layouts/partes/esquema-color la aplica
 * antes de pintar para que no haya parpadeo.
 *
 * Para los gráficos de los CMI (specs 005 y 010): colorDeToken('semaforo-verde', contenedor) devuelve el color del
 * token ya resuelto para el modo activo, y el evento "tema:cambio" del document avisa de que hay que repintarlos.
 */
const CLAVE = 'esquema-color';
const sistemaOscuro = window.matchMedia('(prefers-color-scheme: dark)');

function leer() {
    try {
        const valor = localStorage.getItem(CLAVE);
        return valor === 'light' || valor === 'dark' ? valor : null;
    } catch {
        return null;
    }
}

function guardar(valor) {
    try {
        if (valor) {
            localStorage.setItem(CLAVE, valor);
        } else {
            localStorage.removeItem(CLAVE);
        }
    } catch {
        // Sin almacenamiento (datos del sitio bloqueados): el modo se aplica igual, solo que no se recuerda.
    }
}

/** 'claro' u 'oscuro': el modo que se ve ahora en la página. */
export function modoActual() {
    const esquema = document.querySelector('meta[name="color-scheme"]')?.content;
    const oscuro = esquema === 'dark' || (esquema !== 'light' && sistemaOscuro.matches);
    return oscuro ? 'oscuro' : 'claro';
}

function avisar() {
    document.dispatchEvent(new CustomEvent('tema:cambio', { detail: { modo: modoActual() } }));
}

function aplicar(valor) {
    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
        meta.content = valor ?? 'light dark';
    }
    avisar();
}

/**
 * Color resuelto de un token (p. ej. 'primario', 'semaforo-rojo') tal como se ve dentro de `elemento`
 * (respeta un subárbol con data-modo). Devuelve un color CSS ("rgb(…)") que entiende cualquier librería de gráficos.
 */
export function colorDeToken(nombre, elemento = document.body) {
    const muestra = document.createElement('span');
    muestra.hidden = true;
    muestra.style.color = `var(--color-${nombre})`;
    elemento.append(muestra);
    const color = getComputedStyle(muestra).color;
    muestra.remove();
    return color;
}

/**
 * Aplica `cambio` con una View Transition: el modo nuevo se abre en un círculo desde `boton` (--duracion-tema, 300 ms).
 * - Sin soporte de View Transitions (o si falla), el cambio es inmediato y sin errores.
 * - Con movimiento reducido, el CSS deja un fundido cruzado simple (app.css → "Cambio de tema").
 * - No bloquea la interacción: mientras dura, el navegador pinta capturas y un clic llegaría a <html>; si eso pasa,
 *   la transición termina al instante y el clic se reenvía al elemento que hay en ese punto.
 */
function conTransicion(boton, cambio) {
    if (typeof document.startViewTransition !== 'function') {
        cambio();
        return;
    }

    let transicion;
    try {
        transicion = document.startViewTransition(cambio);
    } catch {
        cambio();
        return;
    }

    const reenviarClic = (evento) => {
        if (evento.target !== document.documentElement) {
            return;
        }
        evento.preventDefault();
        evento.stopImmediatePropagation();
        transicion.skipTransition();
        transicion.finished.finally(() => {
            const destino = document.elementFromPoint(evento.clientX, evento.clientY);
            if (destino instanceof HTMLElement && destino !== document.documentElement) {
                if (destino.matches('input, select, textarea')) {
                    destino.focus();
                }
                destino.click();
            }
        });
    };
    document.addEventListener('click', reenviarClic, true);
    transicion.finished.catch(() => {}).finally(() => document.removeEventListener('click', reenviarClic, true));

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const caja = boton.getBoundingClientRect();
    const x = caja.left + caja.width / 2;
    const y = caja.top + caja.height / 2;
    const radio = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
    // --duracion-tema llega minificada (".3s") o tal cual ("300ms").
    const valor = getComputedStyle(document.documentElement).getPropertyValue('--duracion-tema').trim();
    const duracion = (valor.endsWith('ms') ? Number.parseFloat(valor) : Number.parseFloat(valor) * 1000) || 300;

    transicion.ready
        .then(() => {
            document.documentElement.animate(
                { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radio}px at ${x}px ${y}px)`] },
                { duration: duracion, easing: 'cubic-bezier(0.2, 0, 0, 1)', pseudoElement: '::view-transition-new(root)' },
            );
        })
        .catch(() => {});
}

/** Modo que se ve en `elemento`: el de su panel con data-modo (catálogo) o, si no está en uno, el de la página. */
function modoEn(elemento) {
    return elemento.closest('[data-modo]')?.dataset.modo ?? modoActual();
}

/** El aria-label y el title dicen la acción: "Activar modo oscuro" en modo claro y al revés. */
function rotular(botones) {
    for (const boton of botones) {
        const accion = modoEn(boton) === 'oscuro' ? 'Activar modo claro' : 'Activar modo oscuro';
        boton.setAttribute('aria-label', accion);
        boton.title = accion;
    }
}

/**
 * Conecta el botón de tema (x-ui.boton-tema). Dos estados (Modern Web Guidance, "dark-mode-toggle"):
 * - Sin elección guardada, la página sigue al sistema operativo, también en vivo si cambia el tema del sistema.
 * - Al pulsarlo se pasa al modo contrario del que se ve y se guarda la elección; si ese modo es el del sistema,
 *   se borra y la página vuelve a seguir al sistema. Una elección guardada no se borra porque el sistema cambie
 *   después (p. ej. el cambio automático de día a noche): solo se comprueba al pulsar.
 * El icono lo cambia el CSS; aquí se guarda la elección, se anima el cambio (conTransicion) y se actualizan el
 * aria-label y el title.
 */
export function iniciarBotonTema() {
    const botones = document.querySelectorAll('[data-boton-tema]');
    rotular(botones);

    document.addEventListener('tema:cambio', () => rotular(botones));
    sistemaOscuro.addEventListener('change', avisar);

    // Otra pestaña cambió el tema: se sigue su elección.
    window.addEventListener('storage', (evento) => {
        if (evento.key === CLAVE || evento.key === null) {
            aplicar(leer());
        }
    });

    for (const boton of botones) {
        boton.addEventListener('click', () => {
            const destino = modoEn(boton) === 'oscuro' ? 'light' : 'dark';
            const delSistema = sistemaOscuro.matches ? 'dark' : 'light';
            const valor = destino === delSistema ? null : destino;
            guardar(valor);
            conTransicion(boton, () => aplicar(valor));
        });
    }
}
