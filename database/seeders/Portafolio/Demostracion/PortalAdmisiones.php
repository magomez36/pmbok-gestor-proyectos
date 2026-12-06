<?php

namespace Database\Seeders\Portafolio\Demostracion;

use App\Models\Enums\EstadoProyecto;
use App\Models\User;

/** PRY-001: en Inicio, con el acta en borrador (le falta para avanzar). Salud verde, sin mediciones. */
final class PortalAdmisiones implements ProyectoDemostracion
{
    public function codigo(): string
    {
        return 'PRY-001';
    }

    public function gerente(): string
    {
        return 'gerente1@pmbok.local';
    }

    public function crear(ConstructorDemostracion $c, User $gerente): void
    {
        $c->proyecto(
            'PRY-001',
            'Portal de admisiones en línea',
            'Portal para que los aspirantes se inscriban, suban sus documentos y consulten el resultado de su admisión sin acudir al campus.',
            $gerente,
            EstadoProyecto::EnCurso,
            [],
            creadoHaceDias: 12,
        )
            ->acta(false, 6_500_000, ['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'], 'Reducir a la mitad el tiempo del proceso de admisión con un portal en línea.', -5)
            ->interesados([
                ['Rosa Vega', 'Vicerrectora académica', 5, 5, true, true],
                ['Patricia Luna', 'Directora de admisiones', 4, 5, true],
                ['Ramiro Espinoza', 'Director de TI', 4, 3, true],
                ['Aspirantes', 'Representante de los aspirantes', 1, 5, false],
            ])
            ->entregablesCompletos(['inicio.registro_interesados'], -3);
    }
}
