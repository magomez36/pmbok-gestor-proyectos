<?php

namespace Database\Seeders\Portafolio\Demostracion;

use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\EstadoEntregableProducto as E;
use App\Models\Enums\EstadoIncidente;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstadoSolicitudCambio;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Enums\Fase;
use App\Models\Enums\PrioridadIncidente;
use App\Models\Enums\TipoElementoAlcance as T;
use App\Models\Enums\TipoLineaBase;
use App\Models\Enums\TipoTransicion;
use App\Models\User;

/**
 * PRY-004: en Seguimiento y control y en pausa, con retraso. BAC 200 000,00; PV 160 000,00; EV
 * 142 400,00 (avance 100, 100, 80 y 76 %); AC 146 804,00 → CPI 0,97 y SPI 0,89: amarillo. Volvió a
 * Ejecución por un cambio aprobado (SC-01, cronograma v2) y tiene otro cambio en análisis.
 */
final class MigracionErp implements ProyectoDemostracion
{
    public const COSTO_REAL = 14_680_400;

    public function codigo(): string
    {
        return 'PRY-004';
    }

    public function gerente(): string
    {
        return 'gerente1@pmbok.local';
    }

    public function crear(ConstructorDemostracion $c, User $gerente): void
    {
        $c->proyecto(
            'PRY-004',
            'Migración del ERP académico',
            'Migración de los datos académicos y las integraciones del ERP antiguo a la nueva plataforma institucional.',
            $gerente,
            EstadoProyecto::EnPausa,
            [
                [TipoTransicion::Avance, -230, 'Rosa Vega', 'Sponsor', 'Acta aprobada por el sponsor.'],
                [TipoTransicion::Avance, -200, 'Comité de dirección', 'Comité de dirección', 'Plan y líneas base aprobados.'],
                [TipoTransicion::Avance, -60, 'Rosa Vega', 'Sponsor', 'Migración piloto aceptada: se pasa al seguimiento.'],
                [TipoTransicion::Retroceso, -50, '', '', 'Cambio de alcance aprobado (SC-01) que obliga a replanificar la migración del histórico de notas.'],
                [TipoTransicion::Avance, -30, 'Comité de dirección', 'Comité de dirección', 'Cronograma replanificado (versión 2) y aprobado.'],
            ],
            creadoHaceDias: 260,
        )
            ->acta(true, 21_000_000, ['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'], 'Sustituir el ERP académico antiguo sin perder información histórica.', -250)
            ->interesados([
                ['Rosa Vega', 'Vicerrectora académica', 5, 5, true, true],
                ['Mónica Álvarez', 'Secretaria general académica', 4, 5, true],
                ['Felipe Cueva', 'Director financiero', 5, 3, true],
                ['Ramiro Espinoza', 'Director de TI', 4, 4, true],
                ['Docentes', 'Representante de los docentes', 2, 4, true],
                ['ERPsoft Cía. Ltda.', 'Proveedor del ERP nuevo', 3, 3, false],
            ])
            ->equipo([
                ['Sofía Paredes', 'Analista de datos', 4000, 100, 8],
                ['Diego Carrión', 'Desarrollador de integraciones', 4500, 100, 4],
                ['Elena Vásquez', 'Administradora de base de datos', 5000, 75, 16],
                ['Tomás León', 'Analista de calidad', 3500, 100, 0, -40],
            ], -210)
            ->plan(EnfoqueDesarrollo::Predictivo, 'La migración tiene un alcance cerrado y fechas fijadas por el calendario académico.', -215)
            ->alcance([
                ['1', 'Preparación de la migración', T::Entregable],
                ['1.1', 'Análisis del ERP actual', T::PaqueteTrabajo],
                ['1.2', 'Diseño de la migración', T::PaqueteTrabajo],
                ['2', 'Migración', T::Entregable],
                ['2.1', 'Migración de datos académicos', T::PaqueteTrabajo],
                ['2.2', 'Adaptación de integraciones', T::PaqueteTrabajo],
                ['3', 'Estabilización', T::Entregable],
                ['3.1', 'Soporte posterior a la migración', T::PaqueteTrabajo],
            ])
            ->cronograma([
                'analisis' => ['Análisis del ERP actual', '1.1', -190, -160, 4_000_000, 100, false, 'Sofía Paredes'],
                'diseno' => ['Diseño de la migración', '1.2', -159, -120, 4_000_000, 100, false, 'Elena Vásquez'],
                'migracion' => ['Migración de datos académicos', '2.1', -119, -60, 4_000_000, 80, false, 'Sofía Paredes'],
                'integraciones' => ['Adaptación de integraciones', '2.2', -80, -10, 4_000_000, 76, false, 'Diego Carrión'],
                'hito' => ['Hito: corte de datos validado', '2', -10, -10, 0, 0, true],
                'estabilizacion' => ['Estabilización y soporte', '3.1', 20, 80, 4_000_000, 0],
            ])
            ->presupuesto([
                ['personal', 'Equipo de migración', 13_000_000],
                ['servicios', 'Consultoría del proveedor del ERP', 4_000_000],
                ['software', 'Licencias de herramientas de migración', 2_000_000],
                ['capacitacion', 'Capacitación de secretarías', 1_000_000],
                ['contingencia', 'Reserva de contingencia', 1_500_000, true],
            ])
            ->raci()
            ->riesgos([
                ['Datos históricos inconsistentes en el ERP antiguo', 'tecnico', 4, 4, EstrategiaRiesgo::Mitigar, EstadoRiesgo::EnSeguimiento, 'Sofía Paredes'],
                ['Salida de un miembro clave del equipo', 'organizacional', 3, 3, EstrategiaRiesgo::Mitigar, EstadoRiesgo::Materializado, 'Elena Vásquez'],
                ['Cambios en la normativa del ministerio', 'externo', 2, 4, EstrategiaRiesgo::Aceptar, EstadoRiesgo::Identificado, 'Diego Carrión'],
            ])
            ->comunicaciones();

        // Versión 1 del cronograma (antes del cambio SC-01) y versión 2 vigente.
        $c->lineaBase(TipoLineaBase::Alcance, 1, true, -205);
        $c->lineaBase(TipoLineaBase::Costo, 1, true, -205);
        $c->lineaBase(TipoLineaBase::Cronograma, 1, false, -205, null, [
            'integraciones' => [-80, -30],
            'hito' => [-30, -30],
            'estabilizacion' => [0, 60],
        ]);
        $cambio = $c->solicitudCambio('SC-01', 'Migrar también el histórico de notas desde 2010', EstadoSolicitudCambio::Aprobada, [TipoLineaBase::Cronograma], 20, 0, -58);
        $v2 = $c->lineaBase(TipoLineaBase::Cronograma, 2, true, -52, $cambio->id);
        $cambio->update(['lineas_base_generadas' => [$v2->id]]);
        $c->solicitudCambio('SC-02', 'Añadir los reportes que pide el ministerio', EstadoSolicitudCambio::EnAnalisis, [TipoLineaBase::Alcance, TipoLineaBase::Cronograma, TipoLineaBase::Costo], 20, 1_500_000, -5);

        $c->tareas()
            ->costoReal(self::COSTO_REAL, -185, -11, [
                ['servicio', 'Consultoría del proveedor del ERP', 6],
                ['licencia', 'Licencias de la herramienta de migración', 3],
                ['otro', 'Talleres con las secretarías', 1],
            ])
            ->incidentes([
                ['Notas duplicadas tras la migración de prueba', PrioridadIncidente::Critica, EstadoIncidente::EnProceso, true, -12],
                ['Fallo en la integración con el sistema de pagos', PrioridadIncidente::Alta, EstadoIncidente::Resuelto, false, -25],
                ['Formato incorrecto de las fechas de matrícula', PrioridadIncidente::Media, EstadoIncidente::Cerrado, true, -40],
            ])
            ->entregablesAlCliente([
                ['Datos académicos migrados (piloto)', E::Aceptado, -64],
                ['Integración con el sistema de pagos', E::Rechazado, -20, 'Faltan las pruebas con los pagos parciales.'],
            ])
            ->lecciones([
                [Fase::Ejecucion, 'Perfilar los datos antes de migrarlos', 'tecnica', false],
                [Fase::Ejecucion, 'Ensayar la migración en un entorno espejo', 'calidad', true],
                [Fase::SeguimientoControl, 'Comunicar cada semana los cambios de alcance al comité', 'interesados', true],
            ], false)
            ->mediciones([0.99, 0.98, 0.97], [0.95, 0.92, 0.89], [4.0, 4.0, 3.0])
            ->entregablesCompletos(['fase:inicio'], -232)
            ->entregablesCompletos(['fase:planificacion'], -202)
            ->entregablesCompletos(['fase:ejecucion'], -62)
            ->entregablesCompletos(['control.valor_ganado', 'control.seguimiento_riesgos'], -7);
    }
}
