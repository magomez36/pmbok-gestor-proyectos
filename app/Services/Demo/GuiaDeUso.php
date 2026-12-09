<?php

namespace App\Services\Demo;

use App\Models\Proyecto;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;

/**
 * Guía breve de uso por rol (spec 012, historia 2; prompt.md §9.4 y heurística 10 de Nielsen).
 *
 * El contenido es fijo y en español. La misma guía está en docs/guia-de-uso.md para quien no tenga la
 * aplicación delante; GuiaDeUsoTest comprueba que los dos documentos tienen las mismas secciones.
 */
final class GuiaDeUso
{
    public const SUPERADMIN = 'superadmin';

    public const GERENTE = 'gerente';

    /** @var array<string, string> */
    public const ROLES = [self::SUPERADMIN => 'Superadmin', self::GERENTE => 'Gerente de proyecto'];

    /** Lo que enseña cada proyecto de demostración (README → "Datos de demostración"). */
    public const RECORRIDO = [
        'PRY-001' => 'Fase de Inicio: falta el acta aprobada, así que no puede avanzar. Muestra qué falta para pasar de fase.',
        'PRY-002' => 'Fase de Planificación con todo listo para pasar a Ejecución: enfoque, cronograma, presupuesto, riesgos y líneas base.',
        'PRY-003' => 'Fase de Ejecución con sobrecosto: semáforo en rojo, tablero de tareas, horas, costos e incidentes.',
        'PRY-004' => 'Seguimiento y control, en pausa: retraso, una solicitud de cambio pendiente y el historial de líneas base.',
        'PRY-005' => 'Proyecto cerrado: informe final, lecciones consolidadas y archivo en solo lectura.',
    ];

    public function __construct(private readonly AccesoProyectos $acceso) {}

    /** Rol cuya guía se muestra por defecto: la del propio usuario. */
    public function rolDe(User $usuario): string
    {
        return $usuario->esSuperadmin() ? self::SUPERADMIN : self::GERENTE;
    }

    /** @return list<SeccionGuia> */
    public function secciones(string $rol): array
    {
        return $rol === self::SUPERADMIN ? $this->superadmin() : $this->gerente();
    }

    /**
     * Proyectos de demostración que el usuario puede abrir, en el orden de su código. Vacío si no se
     * cargaron los datos de demostración (por ejemplo, en un entorno real).
     *
     * @return list<ProyectoDeRecorrido>
     */
    public function recorrido(User $usuario): array
    {
        $consulta = Proyecto::query()->whereIn('codigo', array_keys(self::RECORRIDO))->orderBy('codigo');

        return $this->acceso->limitarConsulta($consulta, $usuario)->get()
            ->map(fn (Proyecto $proyecto) => new ProyectoDeRecorrido($proyecto, self::RECORRIDO[$proyecto->codigo]))
            ->values()->all();
    }

    /** @return list<SeccionGuia> */
    private function superadmin(): array
    {
        return [
            new SeccionGuia('Preparar el portafolio', 'Antes de que los gerentes trabajen, crea sus cuentas y sus proyectos.', [
                new PasoGuia('Crea la cuenta de cada gerente de proyecto con su correo; recibirá un enlace para elegir su contraseña.', 'usuarios.index', 'Usuarios', true),
                new PasoGuia('Da de alta cada proyecto con su código, sus fechas y su gerente. Solo el Superadmin crea proyectos y cambia el gerente.', 'proyectos.create', 'Nuevo proyecto', true),
                new PasoGuia('Revisa qué entregables son obligatorios en cada fase. Un proyecto no avanza mientras falte uno obligatorio.', 'entregables.index', 'Entregables por fase', true),
            ]),
            new SeccionGuia('Seguir el portafolio', 'Ves todos los proyectos en modo lectura: no cambias su contenido, eso lo hace su gerente.', [
                new PasoGuia('Abre el cuadro de mando del portafolio: ranking de salud, proyectos en rojo, reparto por fase y presupuesto total frente al ejecutado.', 'cmi.index', 'Cuadro de mando'),
                new PasoGuia('Filtra el portafolio por fase, gerente o estado y abre el detalle de cualquier proyecto para ver su fase y qué le falta.', 'proyectos.index', 'Portafolio'),
                new PasoGuia('Descarga el cuadro de mando en PDF o en Excel con los botones de su encabezado.'),
            ]),
            new SeccionGuia('Configurar los indicadores y los catálogos', 'Las metas, los umbrales y los catálogos son comunes a todos los proyectos.', [
                new PasoGuia('Ajusta la meta y los umbrales del semáforo de cada uno de los 14 indicadores; el cambio se ve al momento en los cuadros de mando.', 'cmi.indicadores.index', 'Indicadores', true),
                new PasoGuia('Añade, renombra o desactiva valores de los catálogos: tipos de riesgo, categorías de presupuesto, tipos de costo y categorías de lecciones.', 'cmi.catalogos.index', 'Catálogos', true),
            ]),
            new SeccionGuia('Controlar y aprender', 'Todo lo importante queda registrado y se puede consultar.', [
                new PasoGuia('Consulta en la bitácora quién hizo qué y cuándo, con los valores anteriores y nuevos; fíltrala por persona, acción o fecha.', 'auditoria.index', 'Bitácora', true),
                new PasoGuia('Busca en la biblioteca las lecciones aprendidas de los proyectos cerrados.', 'cierre.biblioteca', 'Lecciones aprendidas'),
                new PasoGuia('Comprueba la versión y la conexión con la base de datos en la página de estado.', 'estado', 'Estado del sistema'),
            ]),
        ];
    }

    /** @return list<SeccionGuia> */
    private function gerente(): array
    {
        return [
            new SeccionGuia('Empezar', 'Solo ves los proyectos que tienes asignados. La barra de fases de cada proyecto dice en qué fase está y qué falta para avanzar.', [
                new PasoGuia('Abre tus proyectos y entra en el que vas a trabajar; sus pantallas están en «Accesos del proyecto».', 'proyectos.index', 'Mis proyectos'),
                new PasoGuia('Cuando la fase tenga sus entregables obligatorios, usa el botón «Pasar a…» del detalle del proyecto y registra la aprobación con su comentario.'),
            ]),
            new SeccionGuia('Inicio', 'Formaliza el proyecto y a quién afecta.', [
                new PasoGuia('Redacta el acta de constitución: objetivo, justificación, alcance, presupuesto y fechas preliminares, sponsor, supuestos y restricciones.'),
                new PasoGuia('Registra la aprobación del sponsor en el acta.'),
                new PasoGuia('Registra a los interesados con su poder, su interés y su estrategia; la matriz de poder e interés se dibuja sola.'),
            ]),
            new SeccionGuia('Planificación', 'Fija las líneas base de alcance, cronograma y costo.', [
                new PasoGuia('Elige el enfoque (predictivo, ágil o híbrido) y descompón el alcance en una EDT o en un backlog.'),
                new PasoGuia('Construye el cronograma con dependencias e hitos (vista de Gantt) y el presupuesto por partidas.'),
                new PasoGuia('Define el equipo y la matriz RACI, los riesgos con su severidad, el plan de comunicaciones y los criterios de calidad y aceptación.'),
                new PasoGuia('Aprueba la planificación: las líneas base quedan congeladas y solo cambian con una solicitud de cambio aprobada.'),
            ]),
            new SeccionGuia('Ejecución', 'Registra el trabajo real.', [
                new PasoGuia('Mueve las tareas por el tablero y actualiza su avance.'),
                new PasoGuia('Registra las horas y los demás costos reales, los hitos cumplidos y los incidentes.'),
                new PasoGuia('Presenta los entregables al cliente y registra si los acepta o los rechaza con su motivo.'),
            ]),
            new SeccionGuia('Seguimiento y control', 'Mide el desempeño y gobierna los cambios.', [
                new PasoGuia('Calcula el valor ganado en una fecha de corte (PV, EV, AC, CPI, SPI, EAC…) y guarda la medición.'),
                new PasoGuia('Tramita los cambios como solicitudes con su análisis de impacto; al aprobarlas se crea una versión nueva de la línea base.'),
                new PasoGuia('Actualiza el estado de los riesgos y registra las lecciones aprendidas a medida que surgen.'),
            ]),
            new SeccionGuia('Cierre', 'Termina el proyecto de forma ordenada.', [
                new PasoGuia('Comprueba la aceptación de todos los entregables y que no queden cambios pendientes.'),
                new PasoGuia('Genera el informe final frente a las líneas base y consolida las lecciones aprendidas.'),
                new PasoGuia('Registra la aprobación del cierre: el proyecto queda archivado en solo lectura y sus lecciones pasan a la biblioteca.', 'cierre.biblioteca', 'Lecciones aprendidas'),
            ]),
            new SeccionGuia('Cuadro de mando', 'El estado de tus proyectos de un vistazo.', [
                new PasoGuia('Abre el cuadro de mando de tus proyectos y el de cada proyecto: las cuatro perspectivas con su meta, su semáforo y su tendencia.', 'cmi.index', 'Cuadro de mando'),
                new PasoGuia('Registra la satisfacción del sponsor desde el cuadro de mando del proyecto y descárgalo en PDF o en Excel.'),
            ]),
        ];
    }
}
