<?php

namespace App\Services\Demo;

use App\Models\Proyecto;
use App\Models\User;
use App\Services\Acceso\Proyectos\AccesoProyectos;

/**
 * Guía breve de uso por rol (spec 012, historia 2; prompt.md §9.4 y heurística 10 de Nielsen).
 *
 * El contenido es fijo y en español, en guia-de-uso.json: secciones con sus pasos; un paso puede enlazar
 * con una ruta sin parámetros (`ruta` y `enlace`) y no mostrar el enlace al gerente (`soloSuperadmin`).
 * La misma guía está en docs/guia-de-uso.md para quien no tenga la aplicación delante; GuiaDeUsoTest
 * comprueba que los dos documentos tienen las mismas secciones.
 */
final class GuiaDeUso
{
    public const SUPERADMIN = 'superadmin';

    public const GERENTE = 'gerente';

    private const CONTENIDO = __DIR__.'/guia-de-uso.json';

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

    /**
     * @return list<SeccionGuia>
     *
     * @throws \JsonException
     */
    public function secciones(string $rol): array
    {
        /** @var array<string, list<array{titulo: string, descripcion: string, pasos: list<array{texto: string, ruta?: string, enlace?: string, soloSuperadmin?: bool}>}>> $guia */
        $guia = json_decode((string) file_get_contents(self::CONTENIDO), true, flags: JSON_THROW_ON_ERROR);

        return array_map(
            fn (array $seccion) => new SeccionGuia($seccion['titulo'], $seccion['descripcion'], array_map(
                fn (array $paso) => new PasoGuia($paso['texto'], $paso['ruta'] ?? null, $paso['enlace'] ?? null, $paso['soloSuperadmin'] ?? false),
                $seccion['pasos'],
            )),
            $guia[$rol === self::SUPERADMIN ? self::SUPERADMIN : self::GERENTE],
        );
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
}
