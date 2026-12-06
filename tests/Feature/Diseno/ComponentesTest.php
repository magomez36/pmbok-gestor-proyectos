<?php

/*
 * Componentes del sistema de diseño (docs/sistema-de-diseno.md): contrato de accesibilidad de cada uno.
 * Se comprueba el HTML que generan (semántica, ARIA, foco) y que usan solo los tokens de la paleta.
 */

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ViewException;

/**
 * @param  array<string, list<string>>  $errores
 */
function pintar(string $plantilla, array $datos = [], array $errores = []): string
{
    $bolsa = new ViewErrorBag;
    $bolsa->put('default', new MessageBag($errores));
    View::share('errors', $bolsa);

    return Blade::render($plantilla, $datos);
}

describe('botón', function () {
    it('es un botón de envío con área de pulsación y foco visible', function () {
        $html = pintar('<x-formulario.boton>Guardar</x-formulario.boton>');

        expect($html)->toContain('<button type="submit"')
            ->and($html)->toContain('min-h-11')
            ->and($html)->toContain('focus-visible:outline-foco')
            ->and($html)->toContain('bg-primario');
    });

    it('se pinta como enlace con href y conserva el aspecto de la variante', function () {
        $html = pintar('<x-formulario.boton variante="secundario" href="/usuarios">Cancelar</x-formulario.boton>');

        expect($html)->toContain('<a href="/usuarios"')
            ->and($html)->not->toContain('<button')
            ->and($html)->toContain('border-borde-control');
    });

    it('usa el color de error en la variante de peligro, con su degradado', function () {
        expect(pintar('<x-formulario.boton variante="peligro">Eliminar</x-formulario.boton>'))
            ->toContain('bg-error bg-linear-to-b/srgb from-error to-error-hover text-texto-invertido');
    });

    it('lleva un degradado en sRGB del primario a su tono de hover y vuelve al color liso al pasar el ratón', function () {
        expect(pintar('<x-formulario.boton>Guardar</x-formulario.boton>'))
            ->toContain('bg-primario bg-linear-to-b/srgb from-primario to-primario-hover text-texto-invertido hover:bg-primario-hover hover:bg-none');
    });

    it('tiene halo de foco, transición, pulsado solo sin movimiento reducido y estado deshabilitado', function () {
        expect(pintar('<x-formulario.boton disabled>Guardar</x-formulario.boton>'))
            ->toContain('focus-visible:shadow-halo')
            ->toContain('transicion-suave')
            ->toContain('motion-safe:active:scale-[.97]')
            ->toContain('disabled:bg-superficie-alterna disabled:bg-none disabled:text-texto-secundario')
            ->toContain(' disabled');
    });

    it('se pinta cargando con aria-busy y se marca para el estado automático al enviar', function () {
        $cargando = pintar('<x-formulario.boton cargando>Guardando…</x-formulario.boton>');
        $normal = pintar('<x-formulario.boton>Guardar</x-formulario.boton>');
        $enlace = pintar('<x-formulario.boton href="/x" cargando>Abriendo…</x-formulario.boton>');

        expect($cargando)->toContain('<button type="submit" data-boton aria-busy="true"')
            ->and($cargando)->toContain('aria-busy:cursor-progress')
            ->and($normal)->toContain('<button type="submit" data-boton ')
            ->and($normal)->not->toContain('aria-busy="true"')
            ->and($enlace)->toContain('<a href="/x" data-boton aria-busy="true"');
    });
});

describe('campos de formulario', function () {
    it('asocia la etiqueta y la ayuda de una lista desplegable y marca la opción elegida', function () {
        $html = pintar('<x-formulario.seleccion name="rol" label="Rol" vacia="Todos" ayuda="Filtra por rol." :opciones="[\'a\' => \'Uno\', \'b\' => \'Dos\']" value="b" requerido />');

        expect($html)->toContain('<label for="campo-rol"')
            ->and($html)->toContain('<select')
            ->and($html)->toContain('id="campo-rol"')
            ->and($html)->toContain('aria-describedby="campo-rol-ayuda"')
            ->and($html)->toContain('<option value="">Todos</option>')
            ->and($html)->toContain('<option value="b" selected>Dos</option>')
            ->and($html)->toContain('required')
            ->and($html)->toContain('(obligatorio)');
    });

    it('muestra el error en línea de una lista desplegable', function () {
        $html = pintar('<x-formulario.seleccion name="rol" label="Rol" :opciones="[]" />', errores: ['rol' => ['Elige un rol.']]);

        expect($html)->toContain('aria-invalid="true"')
            ->and($html)->toContain('aria-describedby="campo-rol-error"')
            ->and($html)->toContain('id="campo-rol-error"')
            ->and($html)->toContain('<span class="sr-only">Error: </span>Elige un rol.')
            ->and($html)->toContain('border-error');
    });

    it('pinta la fecha con el selector nativo y acepta un Carbon', function () {
        $html = pintar('<x-formulario.fecha name="inicio" label="Inicio" :value="$fecha" min="2026-01-01" />', ['fecha' => Carbon::create(2026, 3, 15)]);

        expect($html)->toContain('type="date"')
            ->and($html)->toContain('value="2026-03-15"')
            ->and($html)->toContain('min="2026-01-01"')
            ->and($html)->toContain('<label for="campo-inicio"');
    });

    it('muestra el error de una fecha', function () {
        $html = pintar('<x-formulario.fecha name="hasta" label="Hasta" />', errores: ['hasta' => ['Debe ser posterior.']]);

        expect($html)->toContain('aria-invalid="true"')->and($html)->toContain('id="campo-hasta-error"');
    });

    it('pinta un área de texto con su ayuda y el valor anterior', function () {
        session()->flashInput(['justificacion' => 'Texto previo']);
        request()->setLaravelSession(app('session.store'));

        $html = pintar('<x-formulario.area-texto name="justificacion" label="Justificación" ayuda="Explica el motivo." maxlength="2000" />');

        expect($html)->toContain('<textarea')
            ->and($html)->toContain('aria-describedby="campo-justificacion-ayuda"')
            ->and($html)->toContain('maxlength="2000"')
            ->and($html)->toContain('>Texto previo</textarea>');
    });

    it('pone el token CSRF y simula PUT en el formulario', function () {
        $html = pintar('<x-formulario.formulario action="/usuarios/1" metodo="put" titulo="titulo-datos">x</x-formulario.formulario>');

        expect($html)->toContain('method="POST"')
            ->and($html)->toContain('name="_token"')
            ->and($html)->toContain('name="_method" value="PUT"')
            ->and($html)->toContain('aria-labelledby="titulo-datos"');
    });

    it('no pone token ni método simulado en un formulario GET', function () {
        $html = pintar('<x-formulario.formulario action="/buscar" metodo="GET">x</x-formulario.formulario>');

        expect($html)->toContain('method="GET"')
            ->and($html)->not->toContain('_token')
            ->and($html)->not->toContain('_method');
    });
});

describe('tabla', function () {
    it('es una región con nombre y enfocable con su caption y la cabecera', function () {
        $html = pintar('<x-ui.tabla id="t" titulo="3 usuarios"><x-slot:cabecera><th scope="col">Nombre</th></x-slot:cabecera><tr><th scope="row">Ana</th></tr></x-ui.tabla>');

        expect($html)->toContain('role="region"')
            ->and($html)->toContain('tabindex="0"')
            ->and($html)->toContain('aria-labelledby="t-titulo"')
            ->and($html)->toContain('<caption id="t-titulo"')
            ->and($html)->toContain('3 usuarios')
            ->and($html)->toContain('<thead')
            ->and($html)->toContain('<th scope="row">Ana</th>');
    });

    it('pinta el estado vacío en lugar de la tabla', function () {
        $html = pintar('<x-ui.tabla titulo="0 usuarios" :vacia="true"><x-slot:vacio><x-ui.estado-vacio titulo="Todavía no hay usuarios.">Crea el primero.</x-ui.estado-vacio></x-slot:vacio></x-ui.tabla>');

        expect($html)->not->toContain('<table')
            ->and($html)->toContain('Todavía no hay usuarios.')
            ->and($html)->toContain('Crea el primero.');
    });
});

describe('paginación', function () {
    function paginador(int $total, int $pagina): LengthAwarePaginator
    {
        return (new LengthAwarePaginator(range(1, 10), $total, 10, $pagina, ['path' => '/usuarios']))->appends(['rol' => 'gerente']);
    }

    it('no pinta nada con una sola página', function () {
        expect(trim(pintar('<x-ui.paginacion :paginador="$p" />', ['p' => paginador(5, 1)])))->toBe('');
    });

    it('marca la página actual, enlaza las vecinas y conserva los filtros', function () {
        $html = pintar('<x-ui.paginacion :paginador="$p" />', ['p' => paginador(30, 2)]);

        expect($html)->toContain('<nav aria-label="Paginación"')
            ->and($html)->toContain('Página 2 de 3')
            ->and($html)->toContain('del 11 al 20 de 30')
            ->and($html)->toContain('aria-current="page" aria-label="Página 2"')
            ->and($html)->toContain('href="/usuarios?rol=gerente&amp;page=1" rel="prev"')
            ->and($html)->toContain('href="/usuarios?rol=gerente&amp;page=3" rel="next"');
    });

    it('resume las páginas lejanas con puntos suspensivos y desactiva Anterior en la primera', function () {
        $html = pintar('<x-ui.paginacion :paginador="$p" />', ['p' => paginador(200, 1)]);

        expect($html)->toContain('<span class="inline-flex')
            ->and($html)->toContain('aria-disabled="true">Anterior</span>')
            ->and($html)->toContain('…')
            ->and($html)->toContain('aria-label="Página 20"')
            ->and($html)->not->toContain('aria-label="Página 10"');
    });

    it('desactiva Siguiente en la última página', function () {
        expect(pintar('<x-ui.paginacion :paginador="$p" />', ['p' => paginador(30, 3)]))->toContain('aria-disabled="true">Siguiente</span>');
    });
});

describe('navegación', function () {
    it('pinta las migas como lista ordenada con la página actual marcada', function () {
        $html = pintar('<x-ui.migas :items="[[\'Usuarios\', \'/usuarios\'], [\'Nuevo usuario\', \'/usuarios/nuevo\']]" />');

        expect($html)->toContain('<nav aria-label="Migas de pan"')
            ->and($html)->toContain('<ol')
            ->and($html)->toContain('href="/usuarios"')
            ->and($html)->toContain('href="/usuarios/nuevo" aria-current="page"');
    });

    it('marca el enlace activo del menú con aria-current y no solo con color', function () {
        $activo = pintar('<x-ui.menu-enlace href="/usuarios" :activo="true">Usuarios</x-ui.menu-enlace>');
        $inactivo = pintar('<x-ui.menu-enlace href="/auditoria">Bitácora</x-ui.menu-enlace>');

        expect($activo)->toContain('aria-current="page"')->and($activo)->toContain('font-bold')->and($activo)->toContain('border-primario')
            ->and($inactivo)->not->toContain('aria-current');
    });

    it('marca la fase actual del progreso y anuncia el estado de cada una', function () {
        $html = pintar('<x-ui.progreso-fases :pasos="$pasos" />', ['pasos' => [
            ['etiqueta' => 'Inicio', 'estado' => 'completado', 'url' => '/p/1/inicio'],
            ['etiqueta' => 'Planificación', 'estado' => 'actual', 'detalle' => 'Falta la línea base de costos'],
            ['etiqueta' => 'Ejecución', 'estado' => 'pendiente'],
        ]]);

        expect($html)->toContain('<nav aria-label="Progreso del ciclo de vida"')
            ->and($html)->toContain('<ol')
            ->and($html)->toContain('href="/p/1/inicio"')
            ->and($html)->toContain('(completada)')
            ->and($html)->toContain('aria-current="step"')
            ->and($html)->toContain('(fase actual)')
            ->and($html)->toContain('Falta la línea base de costos')
            ->and($html)->toContain('(pendiente)')
            ->and(substr_count($html, 'aria-current'))->toBe(1);
    });

    it('pinta el encabezado de página con un solo h1, la descripción y las acciones', function () {
        $html = pintar('<x-ui.encabezado-pagina titulo="Usuarios" id="titulo" descripcion="Cuentas." :migas="[[\'Inicio\', \'/\'], [\'Usuarios\']]"><x-slot:acciones><a href="/nuevo">Nuevo</a></x-slot:acciones></x-ui.encabezado-pagina>');

        expect(substr_count($html, '<h1'))->toBe(1)
            ->and($html)->toMatch('/<h1\s+id="titulo"/')
            ->and($html)->toContain('Cuentas.')
            ->and($html)->toContain('href="/nuevo"')
            ->and($html)->toContain('Migas de pan');
    });
});

describe('mensajes y estados', function () {
    it('anuncia el tipo de alerta con texto además del color', function (string $tipo, string $prefijo, string $clase) {
        $html = pintar('<x-ui.alerta :tipo="$tipo" anunciar="status">Hecho.</x-ui.alerta>', ['tipo' => $tipo]);

        expect($html)->toContain('role="status"')
            ->and($html)->toContain('<span class="sr-only">'.$prefijo.'</span>Hecho.')
            ->and($html)->toContain($clase);
    })->with([
        ['exito', 'Correcto: ', 'bg-exito-suave'],
        ['advertencia', 'Atención: ', 'bg-advertencia-suave'],
        ['error', 'Error: ', 'bg-error-suave'],
        ['informacion', 'Información: ', 'bg-informacion-suave'],
    ]);

    it('no anuncia la alerta si no se pide y admite un título', function () {
        $html = pintar('<x-ui.alerta tipo="advertencia" titulo="Faltan entregables">Sube el acta.</x-ui.alerta>');

        expect($html)->not->toContain('role=')
            ->and($html)->toContain('Faltan entregables')
            ->and($html)->toContain('Sube el acta.');
    });

    it('pinta la insignia con el texto del estado', function () {
        expect(pintar('<x-ui.insignia tipo="exito">Activo</x-ui.insignia>'))->toContain('bg-exito-suave')->toContain('>Activo</span>')
            ->and(pintar('<x-ui.insignia>Borrador</x-ui.insignia>'))->toContain('bg-superficie-alterna');
    });

    it('distingue cada color del semáforo con una forma y un texto para lectores de pantalla', function (string $estado, string $forma) {
        $html = pintar('<x-ui.semaforo :estado="$estado">CPI 1,05</x-ui.semaforo>', ['estado' => $estado]);

        expect($html)->toContain('<span aria-hidden="true" class="text-semaforo-'.$estado.'">'.$forma.'</span>')
            ->and($html)->toContain('Semáforo '.$estado.': ')
            ->and($html)->toContain('bg-semaforo-'.$estado.'-suave')
            ->and($html)->toContain('CPI 1,05');
    })->with([['verde', '●'], ['amarillo', '▲'], ['rojo', '■']]);

    it('rechaza un color de semáforo desconocido', function () {
        pintar('<x-ui.semaforo estado="azul">x</x-ui.semaforo>');
    })->throws(ViewException::class, 'Estado de semáforo desconocido');

    it('explica en el estado vacío qué hacer', function () {
        $html = pintar('<x-ui.estado-vacio titulo="Sin riesgos">Registra el primero.<x-slot:acciones><a href="/r">Nuevo riesgo</a></x-slot:acciones></x-ui.estado-vacio>');

        expect($html)->toContain('Sin riesgos')->toContain('Registra el primero.')->toContain('href="/r"');
    });

    it('agrupa los indicadores en una lista de definición', function () {
        $html = pintar('<x-ui.indicadores><x-ui.indicador etiqueta="CPI" valor="1,05"><x-ui.semaforo estado="verde">Bien</x-ui.semaforo></x-ui.indicador></x-ui.indicadores>');

        expect($html)->toContain('<dl')->toContain('<dt class="text-pequeno text-texto-secundario">CPI</dt>')->toContain('1,05')->toContain('Semáforo verde');
    });

    it('pinta una tarjeta con título como sección con su encabezado', function () {
        $html = pintar('<x-ui.tarjeta titulo="Estado de la cuenta" nivel="3">x<x-slot:acciones><button>Ok</button></x-slot:acciones></x-ui.tarjeta>');

        expect($html)->toMatch('/<section\s+aria-labelledby="tarjeta-estado-de-la-cuenta"/')
            ->and($html)->toContain('<h3 id="tarjeta-estado-de-la-cuenta"')
            ->and($html)->toContain('<button>Ok</button>');
    });

    it('pinta una tarjeta sin título como bloque', function () {
        expect(pintar('<x-ui.tarjeta>x</x-ui.tarjeta>'))->toStartWith('<div');
    });
});

describe('confirmación de acciones destructivas', function () {
    it('en modo página enfoca Cancelar y confirma con el botón de peligro', function () {
        $html = pintar('<x-ui.confirmacion titulo="¿Desactivar a Ana?" action="/usuarios/1/desactivar" cancelar="/usuarios/1/editar" confirmar="Sí, desactivar"><ul><li>No podrá entrar.</li></ul></x-ui.confirmacion>');

        expect($html)->toContain('<h1 id="confirmacion-titulo"')
            ->and($html)->toContain('¿Desactivar a Ana?')
            ->and($html)->toContain('<a href="/usuarios/1/editar"')
            ->and($html)->toContain('autofocus')
            ->and($html)->toContain('action="/usuarios/1/desactivar"')
            ->and($html)->toContain('name="_token"')
            ->and($html)->not->toContain('_method')
            ->and($html)->toContain('bg-error')
            ->and($html)->not->toContain('<dialog');
    });

    it('en modo diálogo abre un dialog nativo con command y simula DELETE', function () {
        $html = pintar('<x-ui.confirmacion titulo="¿Eliminar el riesgo?" action="/riesgos/3" metodo="delete" confirmar="Sí, eliminar" disparador="Eliminar…" id="eliminar-r3">x</x-ui.confirmacion>');

        expect($html)->toContain('command="show-modal" commandfor="eliminar-r3">Eliminar…</button>')
            ->and($html)->toContain('<dialog id="eliminar-r3" aria-labelledby="eliminar-r3-titulo"')
            ->and($html)->toContain('command="close" commandfor="eliminar-r3" autofocus')
            ->and($html)->toContain('name="_method" value="DELETE"')
            ->and($html)->not->toContain('role="dialog"')
            ->and($html)->not->toContain('aria-modal');
    });
});

it('deja el hueco del progreso del ciclo de vida solo cuando una vista lo rellena', function () {
    View::addNamespace('pruebas-diseno', base_path('tests/Feature/Diseno/Vistas'));

    $con = pintar('@include("pruebas-diseno::con-progreso")');
    $sin = pintar('@include("pruebas-diseno::sin-progreso")');

    expect($con)->toContain('Progreso del ciclo de vida')->toContain('aria-current="step"')
        ->and($sin)->not->toContain('Progreso del ciclo de vida');
});

describe('icono', function () {
    it('es decorativo: oculto a los lectores de pantalla y en el color del texto', function () {
        $html = pintar('<x-ui.icono nombre="usuarios" class="size-5" />');

        expect($html)->toContain('aria-hidden="true"')
            ->and($html)->toContain('focusable="false"')
            ->and($html)->toContain('stroke="currentColor"')
            ->and($html)->toContain('class="size-6 shrink-0 size-5"');
    });

    it('tiene el sol y la luna del botón de tema', function (string $nombre) {
        expect(pintar("<x-ui.icono nombre=\"{$nombre}\" />"))->toContain('viewBox="0 0 24 24"');
    })->with(['sol', 'luna']);

    it('rechaza un icono que no existe', function () {
        expect(fn () => pintar('<x-ui.icono nombre="cohete" />'))->toThrow(ViewException::class, 'Icono desconocido: cohete');
    });
});

describe('bienvenida', function () {
    it('saluda con el nombre en el encabezado, dice el rol y la fecha de hoy en la zona de presentación', function () {
        Carbon::setTestNow(Carbon::parse('2026-12-06 03:00:00', 'UTC'));
        config(['app.display_timezone' => 'America/Guayaquil']);

        $html = pintar('<x-ui.bienvenida seccion="Panel de la PMO" nombre="Laura Méndez" rol="Superadmin">Gestiona las cuentas.</x-ui.bienvenida>');
        Carbon::setTestNow();

        expect($html)->toMatch('/<hgroup[^>]*>\s*<p[^>]*>Panel de la PMO<\/p>\s*<h1[^>]*>Hola, Laura Méndez<\/h1>/')
            ->and($html)->toMatch('/<span class="sr-only">Rol: <\/span>Superadmin/')
            ->and($html)->toContain('<time datetime="2026-12-05">Sábado, 5 de diciembre de 2026</time>')
            ->and($html)->toContain('Gestiona las cuentas.');
    });

    it('permite otro nivel de encabezado fuera de la pantalla de inicio', function () {
        expect(pintar('<x-ui.bienvenida seccion="Inicio" nombre="Ana" rol="Gerente" nivel="3" id="ejemplo" />'))
            ->toMatch('/<h3\s+id="ejemplo"/')
            ->not->toContain('<h1');
    });
});

describe('accesos rápidos', function () {
    it('es una lista de tarjetas cuyo título enlaza al destino y se estira sobre toda la tarjeta', function () {
        $html = pintar('<x-ui.accesos-rapidos><x-ui.acceso-rapido titulo="Usuarios" icono="usuarios" href="/usuarios">Crea cuentas.</x-ui.acceso-rapido></x-ui.accesos-rapidos>');

        expect($html)->toMatch('/<ul[^>]*>\s*<li class="flex">\s*<article[^>]*class="relative /')
            ->and($html)->toMatch('/<h3[^>]*>\s*<a href="\/usuarios"[^>]*after:absolute after:inset-0[^>]*>Usuarios<\/a>/')
            ->and($html)->toContain('has-[a:focus-visible]:outline-foco')
            ->and($html)->toContain('Crea cuentas.');
    });

    it('sin destino es algo que llegará más adelante: sin enlace y con "Próximamente" después del título', function () {
        $html = pintar('<x-ui.acceso-rapido titulo="Portafolio" icono="portafolio">Proyectos y gerentes.</x-ui.acceso-rapido>');

        expect($html)->not->toContain('<a ')
            ->and($html)->toMatch('/<h3[^>]*>Portafolio<\/h3>.*Próximamente/s')
            ->and($html)->toContain('border-dashed');
    });
});

describe('nombres propios para repetir un componente en la misma página', function () {
    it('las opciones aceptan otro id de grupo', function () {
        $html = pintar('<x-formulario.opciones name="prioridad" id="prioridad-2" legend="Prioridad" :opciones="[\'baja\' => [\'Baja\', \'\'], \'alta\' => [\'Alta\', \'\']]" />', [], ['prioridad' => ['Elige una prioridad.']]);

        expect($html)->toContain('id="prioridad-2"')
            ->and($html)->toContain('id="prioridad-2-alta"')
            ->and($html)->toContain('aria-describedby="prioridad-2-error"')
            ->and($html)->not->toContain('campo-prioridad');
    });

    it('la paginación y las migas aceptan otro nombre de región', function () {
        $paginador = new LengthAwarePaginator(range(1, 10), 30, 10, 1, ['path' => '/x']);

        expect(pintar('<x-ui.paginacion :paginador="$p" etiqueta="Paginación de riesgos" />', ['p' => $paginador]))->toContain('<nav aria-label="Paginación de riesgos"')
            ->and(pintar('<x-ui.paginacion :paginador="$p" />', ['p' => $paginador]))->toContain('<nav aria-label="Paginación"')
            ->and(pintar('<x-ui.migas etiqueta="Ruta del riesgo" :items="[[\'Riesgos\']]" />'))->toContain('<nav aria-label="Ruta del riesgo"');
    });
});
