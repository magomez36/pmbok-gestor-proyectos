<?php

use App\Models\Enums\Fase;
use App\Models\Proyecto;
use App\Models\Rol;
use App\Models\User;
use App\Services\Cmi\CuadroDeMando;
use App\Services\Cmi\FichaCmi;
use App\Services\Cmi\Semaforo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Rutas;
use Tests\Support\TruncaMongo;

uses(TruncaMongo::class);

// Spec 012, historia 3: los datos de demostración que pide prompt.md §8 (R-8.7) se cargan con un solo
// db:seed y enseñan todos los estados (FR-011 a FR-013; research D-05).

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('carga 1 Superadmin, 3 gerentes y 5 proyectos repartidos entre los gerentes', function () {
    $gerentes = User::query()->where('rol', Rol::Administrador->value)->where('activo', true)->get();

    expect(User::query()->where('rol', Rol::Superadmin->value)->where('activo', true)->count())->toBe(1)
        ->and($gerentes)->toHaveCount(3)
        ->and(Proyecto::query()->count())->toBe(5);

    foreach ($gerentes as $gerente) {
        expect(Proyecto::query()->where('gerente_id', (string) $gerente->id)->count())->toBeGreaterThan(0, "{$gerente->email} no tiene proyectos");
    }
});

it('tiene un proyecto en cada fase, uno en pausa y uno cerrado', function () {
    $proyectos = Proyecto::query()->get();

    expect($proyectos->map(fn (Proyecto $p) => $p->fase->value)->unique()->sort()->values()->all())
        ->toBe(collect(Fase::enOrden())->map(fn (Fase $f) => $f->value)->sort()->values()->all())
        ->and($proyectos->filter(fn (Proyecto $p) => $p->estaCerrado()))->toHaveCount(1)
        ->and($proyectos->pluck('estado')->map(fn ($e) => $e->value)->unique()->count())->toBe(3);
});

it('enseña los tres colores de salud en el cuadro de mando del portafolio, con los cálculos reales', function () {
    $superadmin = User::query()->where('email', 'pmo@pmbok.local')->firstOrFail();
    $colores = collect(app(CuadroDeMando::class)->para($superadmin)->fichas)
        ->map(fn (FichaCmi $ficha) => $ficha->salud->semaforo)->unique(fn (Semaforo $s) => $s->value);

    expect($colores->map(fn (Semaforo $s) => $s->value)->sort()->values()->all())->toBe(['amarillo', 'rojo', 'verde']);
});

it('abre sin errores todas las pantallas de cada proyecto de demostración con su gerente y con el Superadmin', function () {
    $rutas = collect(Rutas::getRoutes()->getRoutes())
        ->filter(fn (Route $ruta) => in_array('GET', $ruta->methods(), true) && $ruta->parameterNames() === ['proyecto'])
        ->reject(fn (Route $ruta) => str_contains($ruta->uri(), 'exportar'));
    $superadmin = User::query()->where('email', 'pmo@pmbok.local')->firstOrFail();

    expect($rutas->count())->toBeGreaterThan(30);

    foreach (Proyecto::query()->get() as $proyecto) {
        $gerente = User::query()->findOrFail($proyecto->gerente_id);
        foreach ([$gerente, $superadmin] as $usuario) {
            foreach ($rutas as $ruta) {
                $estado = $this->actingAs($usuario)->get(url($ruta->uri() === '{proyecto}' ? $proyecto->id : str_replace('{proyecto}', (string) $proyecto->id, $ruta->uri())))->status();

                // Un formulario que no aplica (proyecto cerrado, fase pasada o Superadmin en solo lectura)
                // redirige o responde 403 con su explicación; nunca 404 ni un error del servidor.
                expect($estado)->toBeIn([200, 302, 403], "{$usuario->email} {$proyecto->codigo} /{$ruta->uri()} respondió {$estado}");
            }
        }
    }
});
