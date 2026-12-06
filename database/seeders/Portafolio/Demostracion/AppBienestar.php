<?php

namespace Database\Seeders\Portafolio\Demostracion;

use App\Models\Enums\EnfoqueDesarrollo;
use App\Models\Enums\EstadoProyecto;
use App\Models\Enums\EstadoRiesgo;
use App\Models\Enums\EstrategiaRiesgo;
use App\Models\Enums\TipoElementoAlcance as T;
use App\Models\Enums\TipoTransicion;
use App\Models\User;

/**
 * PRY-002: en Planificación con todos sus entregables obligatorios completos: listo para pasar a
 * Ejecución. Todo el cronograma es futuro, así que no hay valor ganado todavía (salud verde).
 */
final class AppBienestar implements ProyectoDemostracion
{
    public function codigo(): string
    {
        return 'PRY-002';
    }

    public function gerente(): string
    {
        return 'gerente2@pmbok.local';
    }

    public function crear(ConstructorDemostracion $c, User $gerente): void
    {
        $c->proyecto(
            'PRY-002',
            'App móvil de bienestar estudiantil',
            'Aplicación móvil para agendar citas de psicología y medicina, y recibir avisos de bienestar.',
            $gerente,
            EstadoProyecto::EnCurso,
            [[TipoTransicion::Avance, -35, 'Rosa Vega', 'Sponsor', 'Acta aprobada e interesados identificados: se inicia la planificación.']],
            creadoHaceDias: 60,
        )
            ->acta(true, 9_500_000, ['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'], 'Acercar los servicios de bienestar a los estudiantes con una aplicación móvil.', -45)
            ->interesados([
                ['Rosa Vega', 'Vicerrectora académica', 5, 5, true, true],
                ['Gabriela Sánchez', 'Directora de bienestar estudiantil', 4, 5, true],
                ['Ramiro Espinoza', 'Director de TI', 4, 3, true],
                ['Federación de estudiantes', 'Representante estudiantil', 2, 5, true],
                ['Departamento médico', 'Coordinación médica', 3, 4, true],
            ])
            ->equipo([
                ['Daniela Torres', 'Product owner', 3500, 50, 8],
                ['Kevin Ramírez', 'Desarrollador móvil', 4000, 100, 12],
                ['Andrea Calle', 'Desarrolladora backend', 4000, 100, 4],
                ['Mateo Jaramillo', 'Diseñador UX', 3000, 50, 8],
            ], -30)
            ->plan(EnfoqueDesarrollo::Agil, 'Los requisitos se descubrirán con los estudiantes en cada iteración.', -8)
            ->alcance([
                ['E1', 'Citas de bienestar', T::Epica],
                ['E1.1', 'Como estudiante quiero agendar una cita con psicología', T::Historia],
                ['E1.2', 'Como estudiante quiero cancelar o cambiar mi cita', T::Historia],
                ['E2', 'Avisos y recordatorios', T::Epica],
                ['E2.1', 'Como estudiante quiero recibir un recordatorio de mi cita', T::Historia],
                ['E2.2', 'Como bienestar quiero enviar avisos a todos los estudiantes', T::Historia],
            ])
            ->cronograma([
                'sprint1' => ['Sprint 1: agenda de citas', 'E1.1', 10, 23, 1_500_000, 0],
                'sprint2' => ['Sprint 2: cambios y cancelaciones', 'E1.2', 24, 37, 1_500_000, 0],
                'sprint3' => ['Sprint 3: recordatorios', 'E2.1', 38, 51, 1_500_000, 0],
                'sprint4' => ['Sprint 4: avisos masivos', 'E2.2', 52, 65, 1_500_000, 0],
                'pruebas' => ['Pruebas con estudiantes', 'E2', 66, 79, 1_500_000, 0],
                'publicacion' => ['Publicación en las tiendas', 'E2', 80, 90, 1_500_000, 0],
                'hito' => ['Hito: aplicación publicada', 'E2', 90, 90, 0, 0, true],
            ])
            ->presupuesto([
                ['personal', 'Equipo de desarrollo y diseño', 6_000_000],
                ['software', 'Cuentas de desarrollador y servicios en la nube', 1_500_000],
                ['servicios', 'Pruebas de usabilidad con estudiantes', 1_000_000],
                ['capacitacion', 'Capacitación del personal de bienestar', 500_000],
                ['contingencia', 'Reserva de contingencia', 900_000, true],
            ])
            ->raci()
            ->riesgos([
                ['Baja adopción de la aplicación por los estudiantes', 'organizacional', 3, 4, EstrategiaRiesgo::Mitigar, EstadoRiesgo::Identificado, 'Daniela Torres'],
                ['Rechazo de la publicación en las tiendas', 'externo', 2, 4, EstrategiaRiesgo::Mitigar, EstadoRiesgo::Identificado, 'Kevin Ramírez'],
                ['Protección de los datos de salud', 'tecnico', 2, 5, EstrategiaRiesgo::Evitar, EstadoRiesgo::Identificado, 'Andrea Calle'],
            ])
            ->comunicaciones()
            ->lineasBaseIniciales(-3)
            ->entregablesCompletos(['fase:inicio'], -37)
            ->entregablesCompletos(['fase:planificacion'], -3);
    }
}
