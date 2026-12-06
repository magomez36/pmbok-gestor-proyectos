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

/** Conecta el selector del encabezado (x-ui.selector-tema). */
export function iniciarSelectorTema() {
    sistemaOscuro.addEventListener('change', avisar);

    const select = document.querySelector('[data-selector-tema] select');
    if (!select) {
        return;
    }

    const opcionSistema = select.querySelector('option[value="sistema"]');
    const rotularSistema = () => {
        opcionSistema.textContent = `Sistema (${sistemaOscuro.matches ? 'oscuro' : 'claro'})`;
    };

    rotularSistema();
    select.value = leer() ?? 'sistema';

    select.addEventListener('change', () => {
        const valor = select.value === 'sistema' ? null : select.value;
        guardar(valor);
        aplicar(valor);
    });

    sistemaOscuro.addEventListener('change', rotularSistema);

    // Otra pestaña cambió el tema: se sigue su elección.
    window.addEventListener('storage', (evento) => {
        if (evento.key === CLAVE || evento.key === null) {
            const valor = leer();
            select.value = valor ?? 'sistema';
            aplicar(valor);
        }
    });
}
