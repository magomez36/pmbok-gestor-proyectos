import { iniciarCargaDeBotones } from './botones';
import { iniciarBotonTema } from './tema';

/*
 * Sistema de diseño (docs/sistema-de-diseno.md → "Confirmación").
 *
 * Los botones con command="show-modal" / command="close" y commandfor abren y cierran un <dialog> sin JavaScript
 * (Invoker Commands, Baseline desde diciembre de 2025). Para los navegadores anteriores, esta alternativa mínima
 * hace lo mismo; solo se activa si el navegador no lo soporta (Modern Web Guidance, "dialog").
 */
if (!('commandForElement' in HTMLButtonElement.prototype)) {
    document.addEventListener('click', (evento) => {
        const boton = evento.target instanceof Element ? evento.target.closest('button[commandfor]') : null;
        const destino = boton ? document.getElementById(boton.getAttribute('commandfor')) : null;

        if (!(destino instanceof HTMLDialogElement)) {
            return;
        }

        const orden = boton.getAttribute('command');

        if (orden === 'show-modal' && !destino.open) {
            destino.showModal();
        } else if (orden === 'close' || orden === 'request-close') {
            destino.close();
        }
    });
}

// Botón de tema del encabezado (sol / luna; por defecto sigue al sistema): resources/js/tema.js.
iniciarBotonTema();

// Estado "cargando" del botón que envía un formulario POST: resources/js/botones.js.
iniciarCargaDeBotones();
