/*
 * Gráficas de barras de los cuadros de mando (spec 005, contracts/rutas-http.md → "Gráficas"; research D-07 a D-09).
 *
 * Cada [data-grafica-cmi] dibuja la tabla de la página que indica data-tabla: la etiqueta de cada barra es el
 * <th scope="row"> y el valor, la celda con data-valor. Así la gráfica y la tabla no pueden mostrar datos distintos.
 * Los colores salen de los tokens y se repintan cuando cambia el modo claro u oscuro.
 */
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';
import { colorDeToken } from '../tema';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

function leerTabla(id) {
    const tabla = document.getElementById(`${id}-titulo`)?.closest('table');
    const filas = [...(tabla?.querySelectorAll('tbody tr') ?? [])];

    return {
        etiquetas: filas.map((fila) => fila.querySelector('th[scope="row"]')?.textContent.trim() ?? ''),
        valores: filas.map((fila) => Number(fila.querySelector('[data-valor]')?.textContent.trim() ?? 0)),
    };
}

function pintar(grafica, contenedor) {
    const texto = colorDeToken('texto', contenedor);
    const rejilla = colorDeToken('borde', contenedor);
    const { x, y } = grafica.options.scales;

    grafica.data.datasets[0].backgroundColor = colorDeToken('primario', contenedor);
    x.ticks.color = texto;
    y.ticks.color = texto;
    x.grid.color = rejilla;
    x.border.color = rejilla;
    y.border.color = rejilla;
    Object.assign(grafica.options.plugins.tooltip, {
        backgroundColor: texto,
        titleColor: colorDeToken('superficie', contenedor),
        bodyColor: colorDeToken('superficie', contenedor),
    });
}

function dibujar(contenedor) {
    const { etiquetas, valores } = leerTabla(contenedor.dataset.tabla);
    if (etiquetas.length === 0) {
        return;
    }

    // Visible antes de crear la gráfica: Chart.js mide el contenedor.
    contenedor.hidden = false;
    const lienzo = contenedor.querySelector('canvas');
    lienzo.parentElement.style.height = `${3 + 2.5 * etiquetas.length}rem`;
    const fuente = { family: getComputedStyle(contenedor).fontFamily, size: 14 };
    const grafica = new Chart(lienzo, {
        type: 'bar',
        data: { labels: etiquetas, datasets: [{ label: 'Proyectos', data: valores, maxBarThickness: 28 }] },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            animation: false,
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0, font: fuente }, grid: {}, border: {} },
                y: { ticks: { autoSkip: false, font: fuente }, grid: { display: false }, border: {} },
            },
            plugins: { tooltip: { displayColors: false } },
        },
    });

    const repintar = () => {
        pintar(grafica, contenedor);
        grafica.update();
    };
    repintar();
    document.addEventListener('tema:cambio', repintar);
}

export function iniciarGraficas(contenedores) {
    contenedores.forEach(dibujar);
}
