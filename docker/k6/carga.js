// Prueba de carga del entorno temporal de cada PR (spec 011, contracts/pipeline.md → "Prueba de carga";
// research D-13). 60 s con 10 usuarios virtuales: 2 anónimos y 8 con sesión (PMO y gerente).
//
// NUNCA contra producción (FR-029): el plan gratuito de Atlas y Render no lo soportaría. El guion
// solo acepta los hosts del entorno temporal o de la máquina local.

import http from 'k6/http';
import exec from 'k6/execution';
import { check, sleep } from 'k6';

const BASE_URL = (__ENV.BASE_URL || 'http://app:8000').replace(/\/+$/, '');
const CONTRASENA = __ENV.DEMO_CONTRASENA || '';
const HOSTS_PERMITIDOS = ['app', 'localhost', '127.0.0.1'];

const PMO = { correo: 'pmo@pmbok.local', nombre: 'Laura Méndez' };

// Los usuarios virtuales del escenario "gerente" se reparten entre los tres gerentes: varios inicios de
// sesión simultáneos con la misma cuenta provocan un WriteConflict de MongoDB en la spec 002 (research D-33).
const GERENTES = [
    { correo: 'gerente1@pmbok.local', nombre: 'Carlos Ruiz' },
    { correo: 'gerente2@pmbok.local', nombre: 'Ana Torres' },
    { correo: 'gerente3@pmbok.local', nombre: 'Diego Paredes' },
];

// Separación entre los primeros inicios de sesión de los usuarios virtuales con sesión (segundos).
const ESCALON_INICIO_SESION = 1.5;

const DURACION = '60s';

export const options = {
    // Cada usuario virtual conserva su cookie de sesión entre iteraciones (k6 la borra por defecto).
    noCookiesReset: true,
    scenarios: {
        publico: { executor: 'constant-vus', vus: 2, duration: DURACION, exec: 'publico' },
        pmo: { executor: 'constant-vus', vus: 4, duration: DURACION, exec: 'pmo' },
        gerente: { executor: 'constant-vus', vus: 4, duration: DURACION, exec: 'gerente' },
    },
    thresholds: {
        checks: ['rate>0.95'],
    },
};

function hostDe(url) {
    const coincidencia = /^https?:\/\/([^/:?#]+)/i.exec(url);

    return coincidencia ? coincidencia[1].toLowerCase() : '';
}

export function setup() {
    const host = hostDe(BASE_URL);

    if (!HOSTS_PERMITIDOS.includes(host) || host.endsWith('.onrender.com')) {
        exec.test.abort(
            `La prueba de carga solo se ejecuta contra el entorno temporal (${HOSTS_PERMITIDOS.join(', ')}). ` +
                `BASE_URL apunta a "${host}": nunca se carga producción (FR-029).`,
        );
    }

    if (CONTRASENA.length < 12) {
        exec.test.abort('Falta DEMO_CONTRASENA (mínimo 12 caracteres) para entrar con los usuarios de demostración.');
    }
}

function pausa() {
    sleep(0.5 + Math.random() * 0.5);
}

export function publico() {
    const estado = http.get(`${BASE_URL}/estado.json`, { tags: { pagina: 'estado' } });
    check(estado, { 'estado.json responde 200': (r) => r.status === 200 });
    pausa();

    const inicio = http.get(`${BASE_URL}/iniciar-sesion`, { tags: { pagina: 'iniciar-sesion' } });
    check(inicio, { 'iniciar sesión responde 200': (r) => r.status === 200 });
    pausa();
}

// Cada usuario virtual inicia sesión una vez y conserva la cookie de sesión.
let sesionIniciada = false;

function iniciarSesion(usuario) {
    const formulario = http.get(`${BASE_URL}/iniciar-sesion`, { tags: { pagina: 'iniciar-sesion' } });
    const token = formulario.html().find('input[name="_token"]').attr('value');

    const respuesta = http.post(
        `${BASE_URL}/iniciar-sesion`,
        { _token: token, email: usuario.correo, password: CONTRASENA },
        { tags: { pagina: 'iniciar-sesion' } },
    );

    sesionIniciada = check(respuesta, {
        'el inicio de sesión entra en la aplicación': (r) => r.status === 200 && !r.url.endsWith('/iniciar-sesion'),
    });
    pausa();
}

function comprobarPagina(respuesta, usuario, nombre) {
    return check(respuesta, {
        [`${nombre} responde 200`]: (r) => r.status === 200,
        [`${nombre} no es la pantalla de inicio de sesión`]: (r) => !r.url.endsWith('/iniciar-sesion'),
        [`${nombre} muestra el nombre de la persona`]: (r) => typeof r.body === 'string' && r.body.includes(usuario.nombre),
    });
}

function recorrido(usuario) {
    if (!sesionIniciada) {
        // Escalona el primer inicio de sesión para que no coincidan con la misma cuenta (research D-33).
        if (exec.vu.iterationInScenario === 0) {
            sleep((exec.vu.idInTest % 4) * ESCALON_INICIO_SESION);
        }
        iniciarSesion(usuario);
    }

    comprobarPagina(http.get(`${BASE_URL}/`, { tags: { pagina: 'inicio' } }), usuario, 'el inicio');
    pausa();

    const listado = http.get(`${BASE_URL}/proyectos`, { tags: { pagina: 'proyectos' } });
    comprobarPagina(listado, usuario, 'el portafolio');
    pausa();

    const enlace = /\/proyectos\/([a-f0-9]{24})"/.exec(typeof listado.body === 'string' ? listado.body : '');
    if (enlace) {
        const detalle = http.get(`${BASE_URL}/proyectos/${enlace[1]}`, { tags: { pagina: 'proyecto' } });
        comprobarPagina(detalle, usuario, 'el detalle del proyecto');
        pausa();
    }
}

export function pmo() {
    recorrido(PMO);
}

export function gerente() {
    recorrido(GERENTES[exec.vu.idInTest % GERENTES.length]);
}
