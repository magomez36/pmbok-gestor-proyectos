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
 * PRY-005: ciclo completo y cerrado. BAC 80 000,00; PV y EV 80 000,00 (todo terminado); AC
 * 79 207,92 → CPI 1,01 y SPI 1,00: verde. Un cambio aprobado generó la versión 2 del alcance.
 */
final class BibliotecaDigital implements ProyectoDemostracion
{
    public const COSTO_REAL = 7_920_792;

    public function codigo(): string
    {
        return 'PRY-005';
    }

    public function gerente(): string
    {
        return 'gerente2@pmbok.local';
    }

    public function crear(ConstructorDemostracion $c, User $gerente): void
    {
        $c->proyecto(
            'PRY-005',
            'Plataforma de biblioteca digital',
            'Catálogo en línea, préstamos digitales y repositorio de tesis de la biblioteca universitaria.',
            $gerente,
            EstadoProyecto::Cerrado,
            [
                [TipoTransicion::Avance, -290, 'Rosa Vega', 'Sponsor', 'Acta aprobada por el sponsor.'],
                [TipoTransicion::Avance, -250, 'Comité de dirección', 'Comité de dirección', 'Líneas base aprobadas.'],
                [TipoTransicion::Avance, -120, 'Rosa Vega', 'Sponsor', 'Catálogo y préstamos en producción.'],
                [TipoTransicion::Avance, -45, 'Comité de dirección', 'Comité de dirección', 'Seguimiento cerrado sin desviaciones.'],
                [TipoTransicion::Cierre, -5, 'Rosa Vega', 'Sponsor', 'Entregables aceptados e informe final aprobado: se cierra el proyecto.'],
            ],
            creadoHaceDias: 320,
        )
            ->acta(true, 8_500_000, ['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'], 'Ofrecer los servicios de la biblioteca en línea, a cualquier hora.', -300)
            ->interesados([
                ['Rosa Vega', 'Vicerrectora académica', 5, 5, true, true],
                ['Inés Paredes', 'Directora de biblioteca', 4, 5, true],
                ['Ramiro Espinoza', 'Director de TI', 4, 3, true],
                ['Docentes investigadores', 'Representante de los investigadores', 2, 4, true],
                ['Estudiantes', 'Representante estudiantil', 1, 4, true],
            ])
            ->equipo([
                ['Valeria Mora', 'Analista funcional', 3000, 100, 16],
                ['Iván Castillo', 'Desarrollador', 3500, 100, 12],
                ['Natalia Guerrero', 'Bibliotecaria documentalista', 2500, 50, 8],
            ], -260)
            ->plan(EnfoqueDesarrollo::Predictivo, 'Alcance bien definido por las normas bibliotecarias.', -255)
            ->alcance([
                ['1', 'Catálogo en línea', T::Entregable],
                ['1.1', 'Requisitos del catálogo', T::PaqueteTrabajo],
                ['1.2', 'Catálogo y préstamos digitales', T::PaqueteTrabajo],
                ['2', 'Repositorio institucional', T::Entregable],
                ['2.1', 'Repositorio de tesis', T::PaqueteTrabajo],
                ['2.2', 'Pruebas y capacitación', T::PaqueteTrabajo],
            ])
            ->cronograma([
                'requisitos' => ['Requisitos del catálogo digital', '1.1', -245, -215, 2_000_000, 100, false, 'Valeria Mora'],
                'catalogo' => ['Desarrollo del catálogo y los préstamos', '1.2', -214, -130, 2_000_000, 100, false, 'Iván Castillo'],
                'repositorio' => ['Repositorio de tesis', '2.1', -129, -70, 2_000_000, 100, false, 'Iván Castillo'],
                'pruebas' => ['Pruebas y capacitación', '2.2', -69, -20, 2_000_000, 100, false, 'Natalia Guerrero'],
                'hito' => ['Hito: biblioteca digital en producción', '2', -20, -20, 0, 100, true],
            ])
            ->presupuesto([
                ['personal', 'Equipo del proyecto', 5_000_000],
                ['software', 'Plataforma de biblioteca digital', 1_500_000],
                ['servicios', 'Digitalización de tesis antiguas', 1_000_000],
                ['capacitacion', 'Capacitación de bibliotecarios', 500_000],
                ['contingencia', 'Reserva de contingencia', 500_000, true],
            ])
            ->raci()
            ->riesgos([
                ['Derechos de autor de las tesis antiguas', 'externo', 3, 4, EstrategiaRiesgo::Mitigar, EstadoRiesgo::Cerrado, 'Natalia Guerrero'],
                ['Baja calidad de la digitalización', 'tecnico', 2, 3, EstrategiaRiesgo::Transferir, EstadoRiesgo::Cerrado, 'Valeria Mora'],
                ['Resistencia al cambio del personal de biblioteca', 'organizacional', 3, 3, EstrategiaRiesgo::Mitigar, EstadoRiesgo::Cerrado, 'Valeria Mora'],
            ])
            ->comunicaciones();

        $c->lineaBase(TipoLineaBase::Cronograma, 1, true, -252);
        $c->lineaBase(TipoLineaBase::Costo, 1, true, -252);
        $c->lineaBase(TipoLineaBase::Alcance, 1, false, -252);
        $cambio = $c->solicitudCambio('SC-01', 'Incluir los artículos científicos en el repositorio', EstadoSolicitudCambio::Aprobada, [TipoLineaBase::Alcance], 0, 0, -100);
        $v2 = $c->lineaBase(TipoLineaBase::Alcance, 2, true, -95, $cambio->id);
        $cambio->update(['lineas_base_generadas' => [$v2->id]]);
        $c->solicitudCambio('SC-02', 'Aplicación móvil nativa de la biblioteca', EstadoSolicitudCambio::Rechazada, [TipoLineaBase::Alcance, TipoLineaBase::Costo], 60, 3_000_000, -80);

        $c->tareas()
            ->costoReal(self::COSTO_REAL, -240, -21, [
                ['licencia', 'Suscripción de la plataforma de biblioteca', 5],
                ['servicio', 'Digitalización de tesis antiguas', 4],
                ['otro', 'Talleres para bibliotecarios', 1],
            ])
            ->incidentes([
                ['Búsqueda sin resultados con tildes', PrioridadIncidente::Media, EstadoIncidente::Cerrado, true, -60],
                ['Error al descargar tesis en PDF', PrioridadIncidente::Alta, EstadoIncidente::Cerrado, true, -35],
            ])
            ->entregablesAlCliente([
                ['Catálogo en línea y préstamos digitales', E::Aceptado, -125],
                ['Repositorio de tesis', E::Aceptado, -68],
                ['Manuales y capacitación', E::Aceptado, -22],
            ])
            ->lecciones([
                [Fase::Planificacion, 'Involucrar a los bibliotecarios desde el inicio', 'interesados', true],
                [Fase::Ejecucion, 'Digitalizar por lotes pequeños', 'tecnica', true],
                [Fase::Ejecucion, 'Revisar los derechos de autor antes de publicar', 'gestion', false],
                [Fase::SeguimientoControl, 'Medir el valor ganado cada dos semanas', 'gestion', true],
                [Fase::Cierre, 'Planificar la capacitación con más tiempo', 'equipo', false],
            ], true)
            ->mediciones([0.98, 1.0, 1.01], [0.97, 0.99, 1.0], [4.0, 5.0, 5.0])
            ->informeCierre(8_000_000, self::COSTO_REAL, -20, -20, -6)
            ->entregablesCompletos(['fase:inicio'], -292)
            ->entregablesCompletos(['fase:planificacion'], -252)
            ->entregablesCompletos(['fase:ejecucion'], -122)
            ->entregablesCompletos(['fase:seguimiento_control'], -47)
            ->entregablesCompletos(['fase:cierre'], -6);
    }
}
