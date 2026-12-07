<?php

namespace Database\Seeders\Portafolio\Demostracion;

use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\EstadoEntregableProducto as E;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Enums\Fase;
use App\Models\Enums\PrioridadIncidente;
use App\Models\Enums\TipoElementoAlcance as T;
use App\Models\Enums\TipoTransicion;
use App\Models\User;

/**
 * PRY-003: en Ejecución con sobrecosto. BAC 120 000,00; PV 60 000,00 (las cuatro actividades
 * pasadas); EV 55 800,00 (avance 100, 100, 90 y 82 %); AC 68 050,00 → CPI 0,82 y SPI 0,93: rojo.
 */
final class GestionLaboratorios implements ProyectoDemostracion
{
    public const COSTO_REAL = 6_805_000;

    public function codigo(): string
    {
        return 'PRY-003';
    }

    public function gerente(): string
    {
        return 'gerente3@pmbok.local';
    }

    public function crear(ConstructorDemostracion $c, User $gerente): void
    {
        $c->proyecto(
            'PRY-003',
            'Sistema de gestión de laboratorios',
            'Sistema para reservar los laboratorios, controlar el inventario de equipos y registrar su mantenimiento.',
            $gerente,
            EstadoProyecto::EnCurso,
            [
                [TipoTransicion::Avance, -150, 'Rosa Vega', 'Sponsor', 'Acta aprobada y registro de interesados completo.'],
                [TipoTransicion::Avance, -125, 'Comité de dirección', 'Comité de dirección', 'Líneas base aprobadas por el comité: se inicia la ejecución.'],
            ],
            creadoHaceDias: 180,
        )
            ->acta(true, 12_000_000, ['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'], 'Ordenar el uso de los laboratorios y el inventario de sus equipos.', -170)
            ->interesados([
                ['Rosa Vega', 'Vicerrectora académica', 5, 5, true, true],
                ['Andrés Molina', 'Director de laboratorios', 4, 5, true],
                ['Carmen Ortiz', 'Técnica de laboratorio', 2, 5, true],
                ['Felipe Cueva', 'Director financiero', 5, 2, true],
                ['Asociación de estudiantes de ingeniería', 'Representante estudiantil', 2, 4, true],
                ['LabSoft S.A.', 'Proveedor de equipos', 2, 2, false],
            ])
            ->equipo([
                ['Lucía Herrera', 'Analista funcional', 3500, 100, 16],
                ['Marco Salazar', 'Desarrollador backend', 4000, 100, 8],
                ['Paula Ríos', 'Desarrolladora frontend', 3000, 100, 12],
                ['Jorge Andrade', 'Analista de calidad', 4500, 50, 4],
            ], -140)
            ->plan(EnfoqueDesarrollo::Hibrido, 'Fases predictivas para el inventario y entregas iterativas para las reservas.', -135)
            ->alcance([
                ['1', 'Análisis y diseño', T::Entregable],
                ['1.1', 'Requisitos del sistema', T::PaqueteTrabajo],
                ['1.2', 'Arquitectura y modelo de datos', T::PaqueteTrabajo],
                ['2', 'Módulos del sistema', T::Entregable],
                ['2.1', 'Módulo de reservas de laboratorios', T::PaqueteTrabajo],
                ['2.2', 'Módulo de inventario de equipos', T::PaqueteTrabajo],
                ['3', 'Integración y pruebas', T::Entregable],
                ['3.1', 'Integración con el sistema académico', T::PaqueteTrabajo],
                ['3.2', 'Pruebas de aceptación', T::PaqueteTrabajo],
                ['4', 'Despliegue', T::Entregable],
                ['4.1', 'Capacitación', T::PaqueteTrabajo],
                ['4.2', 'Puesta en producción', T::PaqueteTrabajo],
            ])
            ->cronograma([
                'requisitos' => ['Levantamiento de requisitos', '1.1', -120, -96, 1_500_000, 100, false, 'Lucía Herrera'],
                'arquitectura' => ['Diseño de la arquitectura', '1.2', -95, -71, 1_500_000, 100, false, 'Marco Salazar'],
                'prototipo' => ['Hito: prototipo validado', '1', -70, -70, 0, 100, true],
                'reservas' => ['Desarrollo del módulo de reservas', '2.1', -69, -30, 1_500_000, 90, false, 'Paula Ríos'],
                'inventario' => ['Desarrollo del módulo de inventario', '2.2', -45, -5, 1_500_000, 82, false, 'Marco Salazar'],
                'integracion' => ['Integración con el sistema académico', '3.1', 5, 30, 1_500_000, 0],
                'pruebas' => ['Pruebas de aceptación', '3.2', 31, 50, 1_500_000, 0],
                'capacitacion' => ['Capacitación a usuarios', '4.1', 51, 60, 1_500_000, 0],
                'produccion' => ['Puesta en producción', '4.2', 61, 70, 1_500_000, 0],
                'hito' => ['Hito: sistema en producción', '4', 70, 70, 0, 0, true],
            ])
            ->presupuesto([
                ['personal', 'Equipo de desarrollo', 8_000_000],
                ['equipos', 'Lectores de códigos y tabletas para los laboratorios', 2_000_000],
                ['software', 'Licencias y servicios en la nube', 1_200_000],
                ['servicios', 'Consultoría de integración', 800_000],
                ['contingencia', 'Reserva de contingencia', 1_000_000, true],
            ])
            ->raci()
            ->riesgos([
                ['Aumento del precio de los equipos por el tipo de cambio', 'externo', 4, 5, EstrategiaRiesgo::Mitigar, EstadoRiesgo::Materializado, 'Lucía Herrera'],
                ['Poca disponibilidad de los técnicos para validar', 'organizacional', 3, 3, EstrategiaRiesgo::Mitigar, EstadoRiesgo::EnSeguimiento, 'Paula Ríos'],
                ['Integración compleja con el sistema académico', 'tecnico', 3, 4, EstrategiaRiesgo::Mitigar, EstadoRiesgo::Identificado, 'Marco Salazar'],
                ['Rotación de un desarrollador', 'gestion', 2, 4, EstrategiaRiesgo::Aceptar, EstadoRiesgo::Identificado, 'Lucía Herrera'],
            ])
            ->comunicaciones()
            ->lineasBaseIniciales(-126)
            ->tareas()
            ->costoReal(self::COSTO_REAL, -115, -6, [
                ['material', 'Lectores de códigos de barras para los laboratorios', 5],
                ['licencia', 'Licencias de la plataforma de reservas', 3],
                ['servicio', 'Hospedaje en la nube', 2],
            ])
            ->incidentes([
                ['Error al reservar un laboratorio en horario nocturno', PrioridadIncidente::Alta, EstadoIncidente::Abierto, true, -8],
                ['Lentitud en el listado de equipos', PrioridadIncidente::Media, EstadoIncidente::Resuelto, false, -20],
            ])
            ->entregablesAlCliente([
                ['Módulo de reservas (versión de pruebas)', E::Presentado, -6],
                ['Manual de usuario de reservas', E::EnTrabajo, 0],
            ])
            ->lecciones([[Fase::Ejecucion, 'Validar con los técnicos antes de cerrar cada historia', 'interesados', true]], false)
            ->mediciones([0.95, 0.88, 0.82], [0.99, 0.96, 0.93], [4.0, 4.0, 3.0])
            ->entregablesCompletos(['fase:inicio'], -152)
            ->entregablesCompletos(['fase:planificacion'], -127)
            ->entregablesCompletos(['ejecucion.tareas', 'ejecucion.registro_trabajo'], -10);
    }
}
