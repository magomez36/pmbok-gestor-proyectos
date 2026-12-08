<?php

namespace App\Providers;

use App\Contracts\Indicadores\ServicioIndicadores;
use App\Http\Middleware\Acceso\AsegurarCuentaActiva;
use App\Models\Catalogo;
use App\Models\DefinicionEntregable;
use App\Models\IndicadorKpi;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Policies\Acceso\RegistroAuditoriaPolicy;
use App\Policies\Acceso\UsuarioPolicy;
use App\Policies\Cmi\ConfiguracionCmiPolicy;
use App\Policies\Portafolio\DefinicionEntregablePolicy;
use App\Policies\Portafolio\ProyectoPolicy;
use App\Services\Acceso\Proyectos\AccesoProyectos;
use App\Services\Acceso\Proyectos\AsignadoAGerente;
use App\Services\Acceso\RegistroDenegaciones;
use App\Services\Control\Indicadores\CalculadoraIndicadores;
use App\Services\Estado\VerificadorBaseDatos;
use App\Services\Estado\VerificadorMongoDb;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(VerificadorBaseDatos::class, VerificadorMongoDb::class);
        $this->app->bind(ServicioIndicadores::class, CalculadoraIndicadores::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configurarAcceso();
        $this->configurarPortafolio();
        $this->configurarCmi();
    }

    /**
     * Spec 002: grupo de middleware `interno`, Policies y Gates del área Acceso y registro de
     * accesos denegados (research D-09, D-16).
     */
    private function configurarAcceso(): void
    {
        Route::middlewareGroup('interno', ['auth', 'auth.session', AsegurarCuentaActiva::class]);

        // Las Policies del área están en un subespacio de nombres: se registran a mano (research D-18).
        Gate::policy(User::class, UsuarioPolicy::class);
        Gate::policy(RegistroAuditoria::class, RegistroAuditoriaPolicy::class);

        // Regla de acceso por proyecto para recursos sin Policy propia (contracts/autorizacion-proyectos.md).
        Gate::define('proyecto.ver', fn (User $usuario, AsignadoAGerente $recurso) => $this->app->make(AccesoProyectos::class)->ver($usuario, $recurso));
        Gate::define('proyecto.gestionar', fn (User $usuario, AsignadoAGerente $recurso) => $this->app->make(AccesoProyectos::class)->gestionar($usuario, $recurso));
        Gate::define('proyecto.administrar', fn (User $usuario, AsignadoAGerente $recurso) => $this->app->make(AccesoProyectos::class)->administrar($usuario, $recurso));

        // Solo anota la última denegación para la bitácora; no devuelve nada, así que nunca cambia la
        // decisión de la Policy o del Gate (research D-16).
        Gate::after($this->app->make(RegistroDenegaciones::class)->anotar(...));

        $manejador = $this->app->make(ExceptionHandler::class);

        // Larastan deduce el manejador de Collision; en ejecución es el Handler de Laravel.
        if ($manejador instanceof Handler) { // @phpstan-ignore instanceof.alwaysFalse
            $manejador->renderable(
                fn (HttpException $excepcion, Request $peticion) => $this->app->make(RegistroDenegaciones::class)->registrar($excepcion, $peticion),
            );
        }
    }

    /** Spec 003: Policies del área Portafolio (research D-14). */
    private function configurarPortafolio(): void
    {
        Gate::policy(Proyecto::class, ProyectoPolicy::class);
        Gate::policy(DefinicionEntregable::class, DefinicionEntregablePolicy::class);
    }

    /** Spec 010: Policy de la configuración del cuadro de mando. */
    private function configurarCmi(): void
    {
        Gate::policy(IndicadorKpi::class, ConfiguracionCmiPolicy::class);
        Gate::policy(Catalogo::class, ConfiguracionCmiPolicy::class);
    }
}
