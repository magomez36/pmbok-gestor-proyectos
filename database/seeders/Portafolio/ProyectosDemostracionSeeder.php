<?php

namespace Database\Seeders\Portafolio;

use App\Models\Proyecto;
use App\Models\User;
use Database\Seeders\Portafolio\Demostracion\AppBienestar;
use Database\Seeders\Portafolio\Demostracion\BibliotecaDigital;
use Database\Seeders\Portafolio\Demostracion\ConstructorDemostracion;
use Database\Seeders\Portafolio\Demostracion\GestionLaboratorios;
use Database\Seeders\Portafolio\Demostracion\MigracionErp;
use Database\Seeders\Portafolio\Demostracion\PortalAdmisiones;
use Database\Seeders\Portafolio\Demostracion\ProyectoDemostracion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use MongoDB\Laravel\Connection;

/**
 * Los 5 proyectos de demostración (spec 003, research D-18; FR-033, SC-006): uno por fase, en curso,
 * en pausa y cerrado, con salud verde, amarillo y rojo, repartidos entre los 3 gerentes de prueba de
 * la 002. Solo en local y testing. Idempotente por código: si el proyecto existe, se salta entero.
 * Cada proyecto se crea en una transacción: o queda completo o no queda.
 */
class ProyectosDemostracionSeeder extends Seeder
{
    /** @var list<string> */
    public const ENTORNOS_PERMITIDOS = ['local', 'testing'];

    /** @var list<string> */
    public const CODIGOS = ['PRY-001', 'PRY-002', 'PRY-003', 'PRY-004', 'PRY-005'];

    /** @return list<ProyectoDemostracion> */
    public static function proyectos(): array
    {
        return [new PortalAdmisiones, new AppBienestar, new GestionLaboratorios, new MigracionErp, new BibliotecaDigital];
    }

    public function run(): void
    {
        if (! app()->environment(self::ENTORNOS_PERMITIDOS)) {
            $this->command?->warn('ProyectosDemostracionSeeder: no se crean proyectos de demostración en el entorno "'.app()->environment().'" (solo en local y testing).');

            return;
        }

        $this->asegurarConexion();

        foreach (self::proyectos() as $demostracion) {
            if (Proyecto::query()->where('codigo', $demostracion->codigo())->exists()) {
                continue;
            }

            $gerente = User::query()->where('email', $demostracion->gerente())->first();
            if ($gerente === null) {
                $this->command?->warn("ProyectosDemostracionSeeder: falta el usuario {$demostracion->gerente()}; ejecuta antes UsuariosDePruebaSeeder.");

                continue;
            }

            DB::connection('mongodb')->transaction(
                fn () => $demostracion->crear(app(ConstructorDemostracion::class), $gerente),
            );
        }
    }

    /** Como en UsuariosDePruebaSeeder: tras recrear la base desde Artisan, el cliente queda desconectado. */
    private function asegurarConexion(): void
    {
        $conexion = DB::connection('mongodb');

        if ($conexion instanceof Connection && $conexion->getClient() === null) {
            DB::purge('mongodb');
        }
    }
}
