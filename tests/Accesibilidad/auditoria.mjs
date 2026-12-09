// Revisión automática de accesibilidad (spec 012, contracts/auditoria-accesibilidad.md; research D-02 y D-03).
//
// Entra con cada usuario de demostración, recorre todas las pantallas a las que llega siguiendo los enlaces
// (sin enviar formularios) y pasa axe-core (WCAG 2.0, 2.1 y 2.2, niveles A y AA, más buenas prácticas) en cada
// combinación de modo y ancho. Comprueba también que la página no obliga a desplazarse en horizontal, que no
// hay errores de JavaScript y que ninguna pantalla responde 404 o 5xx.
//
//   node tests/Accesibilidad/auditoria.mjs
//
// Variables (todas opcionales):
//   URL_BASE      aplicación que se revisa (http://localhost:8080)
//   CONTRASENA    contraseña de los usuarios de demostración (la pública del entorno local)
//   MUESTRAS      pantallas que se revisan de cada tipo y usuario, por ejemplo 1 de cada /proyectos/{id} (1)
//   MODOS         combinaciones "modo:ancho" separadas por comas (claro:1440,claro:768,oscuro:1440,oscuro:768,claro:320)
//   TECLADO       "1" para recorrer además cada pantalla con Tab en 1440 px y modo claro (lento)
//   SALIDA        archivo JSON con el resultado (build/accesibilidad/resultado.json)
//   CHROMIUM      ruta de un Chromium ya instalado, si no se usa el de Playwright
//
// Termina con código 1 si encuentra algún problema; el detalle queda en SALIDA.
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname } from 'node:path';
import { chromium } from 'playwright';

const require = createRequire(import.meta.url);
const AXE = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

const BASE = (process.env.URL_BASE ?? 'http://localhost:8080').replace(/\/$/, '');
const CONTRASENA = process.env.CONTRASENA ?? 'Pmbok2026!';
const MUESTRAS = Number(process.env.MUESTRAS ?? 1);
const TECLADO = process.env.TECLADO === '1';
const SALIDA = process.env.SALIDA ?? 'build/accesibilidad/resultado.json';
const USUARIOS = ['pmo@pmbok.local', 'gerente1@pmbok.local', 'gerente2@pmbok.local', 'gerente3@pmbok.local'];
const MODOS = (process.env.MODOS ?? 'claro:1440,claro:768,oscuro:1440,oscuro:768,claro:320').split(',').map((m) => {
    const [modo, ancho] = m.trim().split(':');
    return { modo, esquema: modo === 'oscuro' ? 'dark' : 'light', ancho: Number(ancho) };
});
const REGLAS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];
// Enlaces que no son pantallas: descargas, cierre de sesión, métricas y el catálogo del sistema de diseño (lo revisa su propio PR).
const EXCLUIDOS = /\/exportar\/|\/cerrar-sesion|\/metrics|\/sistema-de-diseno|\.(pdf|xlsx|json)$/;

/** Tipo de pantalla: la ruta con los identificadores sustituidos, para no revisar cien veces la misma vista. */
const tipoDe = (url) => new URL(url).pathname.replace(/[0-9a-f]{24}/g, '{id}');

async function entrar(navegador, correo) {
    const contexto = await navegador.newContext({ locale: 'es-EC', viewport: { width: 1440, height: 900 } });
    const pagina = await contexto.newPage();
    pagina.setDefaultTimeout(30000);
    await pagina.goto(`${BASE}/iniciar-sesion`);
    await pagina.fill('[name=email]', correo);
    await pagina.fill('[name=password]', CONTRASENA);
    await Promise.all([pagina.waitForURL(`${BASE}/`), pagina.click('main button[type=submit], main button')]);
    return { contexto, pagina };
}

/** Recorre la pantalla con Tab: cada control visible recibe el foco, con contorno, en orden y sin trampas. */
async function revisarTeclado(pagina) {
    const esperados = await pagina.evaluate(() => {
        const controles = [...document.querySelectorAll('a[href],button,input:not([type=hidden]),select,textarea,[tabindex="0"],summary')].filter((e) => {
            if (e.disabled || !e.getClientRects().length || getComputedStyle(e).visibility === 'hidden') return false;
            if (e.type === 'radio') {
                const grupo = [...document.querySelectorAll('input[type=radio]')].filter((x) => x.name === e.name);
                return (grupo.find((x) => x.checked) ?? grupo[0]) === e;
            }
            return true;
        });
        controles.forEach((e, i) => (e.dataset.auditoriaFoco = i));
        return controles.length;
    });
    // El resumen de errores y el «Cancelar» de una confirmación reciben el foco al cargar (autofocus);
    // el recorrido empieza por el principio de la página para comprobar también lo que queda antes.
    await pagina.evaluate(() => {
        const inicio = document.createElement('span');
        inicio.tabIndex = -1;
        document.body.prepend(inicio);
        inicio.focus();
    });
    const vistos = [];
    const conContorno = new Set();
    for (let i = 0; i < esperados + 25; i++) {
        await pagina.keyboard.press('Tab');
        const foco = await pagina.evaluate(() => {
            const e = document.activeElement;
            if (!e || e === document.body) return null;
            // El acceso rápido dibuja el foco en su tarjeta, no en el enlace.
            const marcos = [e, e.closest('article')].filter(Boolean);
            return {
                indice: Number(e.dataset.auditoriaFoco ?? -1),
                contorno: marcos.some((x) => { const s = getComputedStyle(x); return s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0; }),
            };
        });
        if (!foco || (vistos.length > 3 && foco.indice === vistos[0] && foco.indice !== vistos.at(-1))) break;
        vistos.push(foco.indice);
        if (foco.contorno) conContorno.add(foco.indice);
    }
    const problemas = [];
    const faltan = [...Array(esperados).keys()].filter((i) => !vistos.includes(i));
    const sinContorno = [...new Set(vistos)].filter((i) => i >= 0 && !conContorno.has(i));
    if (faltan.length) problemas.push(`${faltan.length} controles no reciben el foco con Tab`);
    if (sinContorno.length) problemas.push(`${sinContorno.length} controles sin foco visible`);
    if (!vistos.every((v, i) => !i || v >= vistos[i - 1])) problemas.push('el orden del foco no sigue el del documento');
    return problemas;
}

async function revisarPantalla(pagina, url) {
    const problemas = [];
    for (const { modo, esquema, ancho } of MODOS) {
        await pagina.setViewportSize({ width: ancho, height: 900 });
        await pagina.emulateMedia({ colorScheme: esquema });
        await pagina.waitForTimeout(150);
        await pagina.evaluate(AXE);
        const resultado = await pagina.evaluate((reglas) => window.axe.run(document, { runOnly: reglas, resultTypes: ['violations'] }), REGLAS);
        for (const v of resultado.violations) {
            problemas.push({ modo, ancho, regla: v.id, impacto: v.impact, ayuda: v.help, nodos: v.nodes.slice(0, 3).map((n) => n.target.join(' ')) });
        }
        const desborde = await pagina.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        if (desborde > 0) problemas.push({ modo, ancho, regla: 'reflujo', impacto: 'serious', ayuda: `la página obliga a desplazarse ${desborde} px en horizontal`, nodos: [] });
    }
    await pagina.setViewportSize({ width: 1440, height: 900 });
    await pagina.emulateMedia({ colorScheme: 'light' });
    if (TECLADO) {
        await pagina.goto(url, { waitUntil: 'load' });
        for (const p of await revisarTeclado(pagina)) problemas.push({ modo: 'claro', ancho: 1440, regla: 'teclado', impacto: 'serious', ayuda: p, nodos: [] });
    }
    return problemas;
}

async function recorrer(navegador, correo) {
    const { contexto, pagina } = await entrar(navegador, correo);
    const errores = [];
    pagina.on('pageerror', (e) => errores.push(e.message));
    const cola = [`${BASE}/`];
    const visitadas = new Set();
    const porTipo = new Map();
    const pantallas = [];
    while (cola.length) {
        const url = cola.shift();
        if (visitadas.has(url)) continue;
        visitadas.add(url);
        const tipo = tipoDe(url);
        porTipo.set(tipo, (porTipo.get(tipo) ?? 0) + 1);
        if (porTipo.get(tipo) > MUESTRAS) continue;

        const respuesta = await pagina.goto(url, { waitUntil: 'load' });
        if (!respuesta || !(respuesta.headers()['content-type'] ?? '').includes('text/html')) continue;
        for (const enlace of await pagina.$$eval('a[href]', (as) => as.map((a) => a.href.split('#')[0]))) {
            if (enlace.startsWith(`${BASE}/`) && !EXCLUIDOS.test(enlace) && !visitadas.has(enlace)) cola.push(enlace);
        }
        const antes = errores.length;
        const problemas = respuesta.status() === 404 || respuesta.status() >= 500
            ? [{ regla: 'http', impacto: 'critical', ayuda: `respondió ${respuesta.status()}`, nodos: [] }]
            : await revisarPantalla(pagina, url);
        for (const e of errores.slice(antes)) problemas.push({ regla: 'javascript', impacto: 'serious', ayuda: e, nodos: [] });
        pantallas.push({ usuario: correo, tipo, url: url.replace(BASE, ''), estado: respuesta.status(), problemas });
        console.log(`${problemas.length ? '✗' : '✓'} ${correo.split('@')[0]} ${tipo}${problemas.length ? ` (${problemas.length})` : ''}`);
    }
    await contexto.close();
    return pantallas;
}

const navegador = await chromium.launch(process.env.CHROMIUM ? { executablePath: process.env.CHROMIUM } : {});
const inicio = Date.now();
const pantallas = (await Promise.all(USUARIOS.map((correo) => recorrer(navegador, correo)))).flat();
await navegador.close();

const conProblemas = pantallas.filter((p) => p.problemas.length);
const resumen = {
    url: BASE,
    modos: MODOS.map((m) => `${m.modo} ${m.ancho} px`),
    reglas: REGLAS,
    teclado: TECLADO,
    pantallas: pantallas.length,
    tipos: new Set(pantallas.map((p) => p.tipo)).size,
    analisis: pantallas.length * MODOS.length,
    conProblemas: conProblemas.length,
    segundos: Math.round((Date.now() - inicio) / 1000),
};
mkdirSync(dirname(SALIDA), { recursive: true });
writeFileSync(SALIDA, JSON.stringify({ resumen, pantallas }, null, 2));

console.log(`\n${resumen.pantallas} pantallas (${resumen.tipos} tipos) × ${MODOS.length} combinaciones = ${resumen.analisis} análisis en ${resumen.segundos} s.`);
for (const p of conProblemas) {
    console.log(`\n${p.usuario} ${p.url}`);
    for (const x of p.problemas) console.log(`  - [${x.impacto}] ${x.regla}${x.modo ? ` (${x.modo} ${x.ancho} px)` : ''}: ${x.ayuda} ${x.nodos.join(' | ')}`);
}
console.log(conProblemas.length ? `\n✗ ${conProblemas.length} pantallas con problemas. Detalle en ${SALIDA}.` : '\n✓ Sin problemas de accesibilidad.');
process.exit(conProblemas.length ? 1 : 0);
