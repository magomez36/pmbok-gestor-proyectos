<?php

namespace Tests\Feature\Control\Soporte;

use App\Models\Actividad;
use App\Models\ElementoAlcance;
use App\Models\EntregableProyecto;
use App\Models\Enums\Fase;
use App\Models\Enums\TipoElementoAlcance;
use App\Models\Enums\TipoLineaBase;
use App\Models\LineaBase;
use App\Models\PartidaPresupuesto;
use App\Models\Proyecto;
use App\Models\SolicitudCambio;
use App\Models\User;

/**
 * Proyecto en Seguimiento y control con sus tres líneas base (spec 008): BAC 10 000,00 USD repartido en una
 * actividad terminada (4 000,00), una en curso al 50 % (4 000,00) y una sin empezar (2 000,00), más un hito.
 */
final class Escenario
{
    public User $gerente;

    public Proyecto $proyecto;

    public Actividad $terminada;

    public Actividad $enCurso;

    public Actividad $futura;

    public Actividad $hito;

    public ElementoAlcance $elemento;

    public function __construct()
    {
        $this->gerente = User::factory()->gerente()->create();
        $this->proyecto = Proyecto::factory()->paraGerente($this->gerente)->enFase(Fase::SeguimientoControl)->create();
        $en = ['proyecto_id' => $this->proyecto->id];
        $this->elemento = ElementoAlcance::factory()->create([...$en, 'codigo' => '1', 'nombre' => 'Portal web', 'tipo' => TipoElementoAlcance::Entregable, 'padre_id' => null, 'nivel' => 1, 'orden' => 1]);

        $actividad = fn (string $nombre, string $inicio, string $fin, int $valor, int $avance, array $mas = []) => Actividad::factory()->create([
            ...$en, 'elemento_alcance_id' => $this->elemento->id, 'nombre' => $nombre, 'inicio_planificado' => $inicio, 'fin_planificado' => $fin,
            'valor_planificado_centavos' => $valor, 'porcentaje_avance' => $avance, 'inicio_real' => $avance > 0 ? $inicio : null,
            'fin_real' => $avance === 100 ? $fin : null, ...$mas,
        ]);
        $this->terminada = $actividad('Análisis', '2026-01-01', '2026-01-31', 400_000, 100, ['orden' => 1]);
        $this->enCurso = $actividad('Desarrollo', '2026-02-01', '2026-02-28', 400_000, 50, ['orden' => 2]);
        $this->futura = $actividad('Pruebas', '2036-03-01', '2036-03-31', 200_000, 0, ['orden' => 3]);
        $this->hito = $actividad('Hito: entrega', '2036-03-31', '2036-03-31', 0, 0, ['orden' => 4, 'es_hito' => true]);
        $partida = PartidaPresupuesto::factory()->create([...$en, 'categoria' => 'personal', 'descripcion' => 'Equipo', 'monto_centavos' => 1_000_000]);

        $this->lineaBase(TipoLineaBase::Alcance, ['elementos' => [['id' => $this->elemento->id, 'codigo' => '1', 'nombre' => 'Portal web', 'tipo' => 'entregable']]]);
        $this->lineaBase(TipoLineaBase::Cronograma, ['actividades' => array_map(fn (Actividad $a) => [
            'id' => $a->id, 'nombre' => $a->nombre, 'inicio' => $a->inicio_planificado->toDateString(), 'fin' => $a->fin_planificado->toDateString(),
            'es_hito' => $a->es_hito, 'valor_planificado_centavos' => $a->valor_planificado_centavos,
        ], [$this->terminada, $this->enCurso, $this->futura, $this->hito])]);
        $this->lineaBase(TipoLineaBase::Costo, [
            'partidas' => [['id' => $partida->id, 'categoria' => 'personal', 'descripcion' => 'Equipo', 'monto_centavos' => 1_000_000, 'es_reserva' => false]],
            'total_centavos' => 1_000_000,
        ]);
    }

    /** @param  list<TipoLineaBase>  $lineas */
    public function solicitud(array $lineas = [TipoLineaBase::Cronograma], int $dias = 0, int $costo = 0): SolicitudCambio
    {
        return SolicitudCambio::factory()->enAnalisis()->create([
            'proyecto_id' => $this->proyecto->id, 'codigo' => 'SC-01', 'titulo' => 'Integrar las becas', 'lineas_afectadas' => $lineas,
            'impacto' => ['alcance' => 'Un módulo más.', 'cronograma_dias' => $dias, 'costo_centavos' => $costo, 'riesgos' => 'Ninguno.', 'calidad' => 'Ninguno.'],
        ]);
    }

    public function vigente(TipoLineaBase $tipo): LineaBase
    {
        return LineaBase::query()->where('proyecto_id', $this->proyecto->id)->where('tipo', $tipo->value)->where('vigente', true)->sole();
    }

    public function entregable(string $clave): bool
    {
        return (bool) EntregableProyecto::query()->where('proyecto_id', $this->proyecto->id)->where('clave', $clave)->first()?->completado;
    }

    /** @param  array<string, mixed>  $contenido */
    private function lineaBase(TipoLineaBase $tipo, array $contenido): void
    {
        LineaBase::factory()->create(['proyecto_id' => $this->proyecto->id, 'tipo' => $tipo, 'contenido' => $contenido]);
    }
}
