<?php

namespace App\Services\Portafolio\Fases;

use App\Models\Catalogo;
use App\Models\DefinicionEntregable;
use App\Models\Enums\DominioDesempeno as D;
use App\Models\Enums\Fase;
use App\Models\Enums\ModoCumplimiento;
use App\Models\Enums\PerspectivaCmi as P;
use App\Models\Enums\SentidoIndicador;
use App\Models\Enums\UnidadIndicador as U;
use App\Models\IndicadorKpi;

/**
 * Catálogo inicial (spec 003, data-model.md; research D-12, D-22): entregables por fase basados en
 * prompt.md §3, indicadores del cuadro de mando (prompt.md §4) y catálogos de valores.
 *
 * Idempotente: solo crea lo que falta, por clave o tipo, y nunca modifica lo que ya existe, para no
 * pisar los cambios del Superadmin. Lo usan la migración de datos (todos los entornos) y
 * CatalogoInicialSeeder (tests y entornos locales).
 */
class CatalogoInicial
{
    public function sembrar(): void
    {
        $this->sembrarEntregables();
        $this->sembrarIndicadores();
        $this->sembrarCatalogos();
    }

    /**
     * @return list<array{clave: string, fase: Fase, nombre: string, descripcion: string, dominios: list<D>, obligatorio: bool, spec: string}>
     */
    public static function entregables(): array
    {
        $e = fn (string $clave, Fase $fase, string $nombre, string $descripcion, array $dominios, bool $obligatorio, string $spec) => compact('clave', 'fase', 'nombre', 'descripcion', 'dominios', 'obligatorio', 'spec');

        return [
            $e('inicio.acta_constitucion', Fase::Inicio, 'Acta de constitución aprobada por el sponsor', 'Se completa cuando el sponsor aprueba el acta de constitución del proyecto.', [D::EnfoqueCicloVida, D::Interesados], true, '004'),
            $e('inicio.registro_interesados', Fase::Inicio, 'Registro de interesados con su poder e interés', 'Se completa cuando hay al menos un interesado registrado con su poder, su interés y su estrategia.', [D::Interesados], true, '004'),

            $e('planificacion.enfoque_desarrollo', Fase::Planificacion, 'Enfoque de desarrollo elegido', 'Se completa cuando el gerente elige el enfoque predictivo, ágil o híbrido y lo justifica.', [D::EnfoqueCicloVida], true, '006'),
            $e('planificacion.alcance', Fase::Planificacion, 'Alcance desglosado (EDT/WBS o backlog)', 'Se completa cuando el alcance está descompuesto en una EDT/WBS o en un backlog priorizado.', [D::Planificacion], true, '006'),
            $e('planificacion.cronograma', Fase::Planificacion, 'Cronograma con hitos', 'Se completa cuando el cronograma tiene sus actividades, dependencias e hitos.', [D::Planificacion], true, '006'),
            $e('planificacion.presupuesto', Fase::Planificacion, 'Presupuesto por partidas', 'Se completa cuando el presupuesto está desglosado en partidas.', [D::Planificacion, D::Medicion], true, '006'),
            $e('planificacion.matriz_raci', Fase::Planificacion, 'Matriz de roles (RACI)', 'Se completa cuando cada elemento del alcance tiene asignados sus roles RACI.', [D::Equipo], true, '006'),
            $e('planificacion.registro_riesgos', Fase::Planificacion, 'Registro de riesgos con respuesta y responsable', 'Se completa cuando los riesgos identificados tienen su respuesta y su responsable.', [D::Incertidumbre], true, '006'),
            $e('planificacion.plan_comunicaciones', Fase::Planificacion, 'Plan de comunicaciones', 'Se completa cuando el plan define qué se comunica, a quién, cuándo y por qué medio.', [D::Interesados, D::Planificacion], true, '006'),
            $e('planificacion.criterios_calidad', Fase::Planificacion, 'Criterios de calidad y de aceptación', 'Se completa cuando están definidos los criterios de calidad y de aceptación de los entregables.', [D::Entrega, D::Planificacion], true, '006'),
            $e('planificacion.lineas_base', Fase::Planificacion, 'Líneas base de alcance, cronograma y costo aprobadas', 'Se completa cuando se aprueban las líneas base de alcance, cronograma y costo.', [D::Planificacion, D::Medicion], true, '006'),

            $e('ejecucion.tareas', Fase::Ejecucion, 'Tareas con responsable, estado y avance', 'Se completa cuando el trabajo está organizado en tareas con su responsable, su estado y su avance.', [D::TrabajoProyecto, D::Equipo], true, '007'),
            $e('ejecucion.registro_trabajo', Fase::Ejecucion, 'Horas y costos reales registrados', 'Se completa cuando hay horas y costos reales registrados contra las tareas.', [D::TrabajoProyecto, D::Medicion], true, '007'),
            $e('ejecucion.registro_incidentes', Fase::Ejecucion, 'Registro de incidentes', 'Registro de los incidentes del proyecto y de su resolución.', [D::TrabajoProyecto], false, '007'),
            $e('ejecucion.entregas_cliente', Fase::Ejecucion, 'Entregables presentados al cliente', 'Se completa cuando los entregables se han presentado al cliente para su aceptación.', [D::Entrega], true, '007'),

            $e('control.valor_ganado', Fase::SeguimientoControl, 'Medición del valor ganado con fecha de corte', 'Se completa cuando hay una medición del valor ganado (PV, EV, AC y sus índices) con fecha de corte.', [D::Medicion], true, '008'),
            $e('control.control_cambios', Fase::SeguimientoControl, 'Solicitudes de cambio resueltas', 'Se completa cuando no quedan solicitudes de cambio sin resolver.', [D::Medicion, D::Incertidumbre], true, '008'),
            $e('control.seguimiento_riesgos', Fase::SeguimientoControl, 'Seguimiento de riesgos actualizado', 'Se completa cuando cada riesgo abierto tiene un seguimiento reciente.', [D::Incertidumbre], true, '008'),
            $e('control.lecciones_en_curso', Fase::SeguimientoControl, 'Lecciones aprendidas en curso', 'Lecciones aprendidas registradas durante el seguimiento.', [D::Equipo, D::Medicion], false, '008'),

            $e('cierre.aceptacion_entregables', Fase::Cierre, 'Aceptación formal de todos los entregables', 'Se completa cuando el cliente ha aceptado formalmente todos los entregables.', [D::Entrega], true, '009'),
            $e('cierre.informe_final', Fase::Cierre, 'Informe final frente a las líneas base', 'Se completa cuando el informe final compara el resultado con las líneas base y está aprobado.', [D::Medicion, D::Entrega], true, '009'),
            $e('cierre.lecciones_aprendidas', Fase::Cierre, 'Lecciones aprendidas consolidadas', 'Se completa cuando las lecciones aprendidas del proyecto están consolidadas.', [D::Medicion], true, '009'),
        ];
    }

    /**
     * @return list<array{clave: string, nombre: string, descripcion: string, perspectiva: P, unidad: U, sentido: SentidoIndicador, meta: float, umbral_verde: float, umbral_amarillo: float}>
     */
    public static function indicadores(): array
    {
        $mayor = SentidoIndicador::MayorEsMejor;
        $menor = SentidoIndicador::MenorEsMejor;
        // $valores: meta, umbral verde y umbral amarillo, en ese orden.
        $i = fn (string $clave, string $nombre, string $descripcion, P $perspectiva, U $unidad, SentidoIndicador $sentido, array $valores) => [
            ...compact('clave', 'nombre', 'descripcion', 'perspectiva', 'unidad', 'sentido'),
            'meta' => (float) $valores[0],
            'umbral_verde' => (float) $valores[1],
            'umbral_amarillo' => (float) $valores[2],
        ];

        return [
            $i('cpi', 'Índice de desempeño del costo (CPI)', 'Valor ganado entre costo real: cuánto valor se obtiene por cada dólar gastado.', P::Financiera, U::Indice, $mayor, [1.0, 0.95, 0.85]),
            $i('desviacion_presupuesto', 'Desviación del presupuesto', 'Diferencia porcentual entre el costo real y el valor ganado.', P::Financiera, U::Porcentaje, $menor, [0.0, 5.0, 15.0]),
            $i('eac_frente_bac', 'Estimación a la conclusión frente al presupuesto', 'EAC entre BAC: cuánto costará el proyecto respecto a lo presupuestado.', P::Financiera, U::Indice, $menor, [1.0, 1.05, 1.15]),
            $i('entregables_aceptados', 'Entregables aceptados', 'Porcentaje de los entregables presentados que el cliente aceptó.', P::Cliente, U::Porcentaje, $mayor, [100.0, 90.0, 70.0]),
            $i('satisfaccion_sponsor', 'Satisfacción del sponsor', 'Valoración del sponsor de 1 a 5.', P::Cliente, U::Puntuacion, $mayor, [5.0, 4.0, 3.0]),
            $i('incidentes_cliente_abiertos', 'Incidentes del cliente abiertos', 'Incidentes reportados por el cliente que siguen abiertos.', P::Cliente, U::Cantidad, $menor, [0.0, 2.0, 5.0]),
            $i('spi', 'Índice de desempeño del cronograma (SPI)', 'Valor ganado entre valor planificado: avance real frente al previsto.', P::Procesos, U::Indice, $mayor, [1.0, 0.95, 0.85]),
            $i('hitos_cumplidos', 'Hitos cumplidos', 'Porcentaje de los hitos vencidos que se cumplieron.', P::Procesos, U::Porcentaje, $mayor, [100.0, 90.0, 70.0]),
            $i('cambios_aprobados', 'Cambios aprobados', 'Solicitudes de cambio aprobadas.', P::Procesos, U::Cantidad, $menor, [0.0, 3.0, 6.0]),
            $i('cambios_rechazados', 'Cambios rechazados', 'Solicitudes de cambio rechazadas.', P::Procesos, U::Cantidad, $menor, [0.0, 2.0, 4.0]),
            $i('riesgos_altos_abiertos', 'Riesgos altos abiertos', 'Riesgos con severidad 15 o más que no están cerrados.', P::Procesos, U::Cantidad, $menor, [0.0, 1.0, 3.0]),
            $i('lecciones_registradas', 'Lecciones aprendidas registradas', 'Lecciones aprendidas registradas en el proyecto.', P::Aprendizaje, U::Cantidad, $mayor, [5.0, 3.0, 1.0]),
            $i('horas_capacitacion', 'Horas de capacitación', 'Horas de capacitación por miembro del equipo.', P::Aprendizaje, U::Horas, $mayor, [16.0, 8.0, 4.0]),
            $i('rotacion_equipo', 'Rotación del equipo', 'Porcentaje de miembros que dejaron el equipo.', P::Aprendizaje, U::Porcentaje, $menor, [0.0, 10.0, 25.0]),
        ];
    }

    /**
     * @return array<string, array{nombre: string, valores: list<array{clave: string, nombre: string, activo: bool}>}>
     */
    public static function catalogos(): array
    {
        $valores = fn (array $pares) => array_map(fn (string $clave, string $nombre) => ['clave' => $clave, 'nombre' => $nombre, 'activo' => true], array_keys($pares), $pares);

        return [
            Catalogo::TIPOS_RIESGO => ['nombre' => 'Tipos de riesgo', 'valores' => $valores([
                'tecnico' => 'Técnico', 'externo' => 'Externo', 'organizacional' => 'Organizacional', 'gestion' => 'De gestión del proyecto',
            ])],
            Catalogo::CATEGORIAS_PRESUPUESTO => ['nombre' => 'Categorías de presupuesto', 'valores' => $valores([
                'personal' => 'Personal', 'equipos' => 'Equipos y hardware', 'software' => 'Software y licencias', 'servicios' => 'Servicios externos',
                'capacitacion' => 'Capacitación', 'contingencia' => 'Reserva de contingencia', 'otros' => 'Otros',
            ])],
            Catalogo::TIPOS_COSTO => ['nombre' => 'Tipos de costo', 'valores' => $valores([
                'material' => 'Material', 'servicio' => 'Servicio', 'licencia' => 'Licencia', 'viaje' => 'Viajes', 'otro' => 'Otro',
            ])],
            Catalogo::CATEGORIAS_LECCION => ['nombre' => 'Categorías de lecciones aprendidas', 'valores' => $valores([
                'tecnica' => 'Técnica', 'gestion' => 'Gestión', 'equipo' => 'Equipo', 'interesados' => 'Interesados', 'calidad' => 'Calidad',
            ])],
        ];
    }

    private function sembrarEntregables(): void
    {
        $ordenPorFase = [];

        foreach (self::entregables() as $definicion) {
            $orden = $ordenPorFase[$definicion['fase']->value] = ($ordenPorFase[$definicion['fase']->value] ?? 0) + 10;

            DefinicionEntregable::query()->firstOrCreate(['clave' => $definicion['clave']], [
                ...$definicion,
                'activo' => true,
                'modo' => ModoCumplimiento::Automatico,
                'orden' => $orden,
            ]);
        }
    }

    private function sembrarIndicadores(): void
    {
        $orden = 0;

        foreach (self::indicadores() as $indicador) {
            IndicadorKpi::query()->firstOrCreate(['clave' => $indicador['clave']], [...$indicador, 'activo' => true, 'orden' => $orden += 10]);
        }
    }

    private function sembrarCatalogos(): void
    {
        foreach (self::catalogos() as $tipo => $catalogo) {
            Catalogo::query()->firstOrCreate(['tipo' => $tipo], $catalogo);
        }
    }
}
