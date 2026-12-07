<?php

namespace App\Services\Control;

use App\Models\LeccionAprendida;
use App\Models\Proyecto;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\Cambio;
use App\Services\Acceso\Auditoria\Cambios;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use App\Services\Portafolio\Fases\EntregablesDeFase;

/** Lecciones aprendidas en curso (spec 008, FR-014). Las consolida la spec 009 en el cierre. */
class LeccionesService
{
    private const CAMPOS = ['titulo', 'descripcion', 'categoria', 'es_positiva', 'recomendacion', 'dominios'];

    public function __construct(
        private readonly ReglasControl $reglas,
        private readonly EntregablesControl $entregables,
        private readonly Auditoria $auditoria,
    ) {}

    /** @param  array{titulo: string, descripcion: string, categoria: string, es_positiva: bool, recomendacion: string, dominios: list<string>}  $datos */
    public function registrar(Proyecto $proyecto, array $datos): void
    {
        $this->reglas->cambiar($proyecto->id, function (Proyecto $proyecto) use ($datos) {
            $leccion = LeccionAprendida::query()->create([
                ...$datos,
                'proyecto_id' => $proyecto->id,
                'fase' => $proyecto->fase,
                'registrada_por' => EntregablesDeFase::actor(),
                'registrada_en' => now(),
                'consolidada' => false,
            ]);
            $this->anotar($leccion, 'control.leccion.registrada', 'Registro de una lección aprendida', Cambios::entre([], $leccion->only(self::CAMPOS), self::CAMPOS));
            $this->entregables->leccionRegistrada($proyecto, $leccion->id, $leccion->titulo);
        });
    }

    /** @param  array{titulo: string, descripcion: string, categoria: string, es_positiva: bool, recomendacion: string, dominios: list<string>}  $datos */
    public function editar(LeccionAprendida $leccion, array $datos): void
    {
        $this->reglas->cambiar($leccion->proyecto_id, function () use ($leccion, $datos) {
            $leccion = LeccionAprendida::query()->whereKey($leccion->getKey())->firstOrFail();
            $this->reglas->exigir('leccion', $this->reglas->editarLeccion($leccion));

            $antes = $leccion->only(self::CAMPOS);
            $leccion->update($datos);
            $cambios = Cambios::entre($antes, $leccion->only(self::CAMPOS), self::CAMPOS);
            if ($cambios !== []) {
                $this->anotar($leccion, 'control.leccion.editada', 'Edición de una lección aprendida', $cambios);
            }
        });
    }

    /** @param  list<Cambio>  $cambios */
    private function anotar(LeccionAprendida $leccion, string $accion, string $descripcion, array $cambios): void
    {
        $this->auditoria->registrar($accion, $descripcion, new ElementoAuditado('Lección aprendida', $leccion->id, $leccion->titulo), $cambios, proyectoId: $leccion->proyecto_id);
    }
}
