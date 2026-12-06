/*
 * Estado "cargando" de los botones (x-formulario.boton; docs/sistema-de-diseno.md → "Botón").
 *
 * Al enviar un formulario POST, el botón del sistema de diseño que lo envió pasa a aria-busy="true": muestra un aro
 * que gira (fijo con movimiento reducido) mientras llega la página siguiente, y un segundo envío del mismo formulario
 * se ignora. Los formularios GET (filtros) no cambian. Si la persona vuelve atrás y el navegador restaura la página
 * de su caché (bfcache), el botón deja de estar ocupado.
 */
export function iniciarCargaDeBotones() {
    document.addEventListener('submit', (evento) => {
        const formulario = evento.target;
        if (!(formulario instanceof HTMLFormElement) || evento.defaultPrevented || formulario.method !== 'post') {
            return;
        }

        if (formulario.querySelector('[data-enviando]')) {
            evento.preventDefault();
            return;
        }

        const boton = evento.submitter?.closest('[data-boton]') ?? formulario.querySelector('[data-boton][type="submit"]');
        if (boton) {
            boton.setAttribute('aria-busy', 'true');
            boton.dataset.enviando = '';
        }
    });

    window.addEventListener('pageshow', (evento) => {
        if (evento.persisted) {
            for (const boton of document.querySelectorAll('[data-enviando]')) {
                boton.removeAttribute('aria-busy');
                delete boton.dataset.enviando;
            }
        }
    });
}
