<?php

namespace App\Services\Calidad;

use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Busca colores escritos a mano en las vistas Blade (docs/sistema-de-diseno.md → "Check del CI"):
 * clases de la paleta por defecto de Tailwind (bg-blue-700, text-white…), colores hexadecimales, funciones de
 * color (rgb(), hsl(), oklch()…) y colores con nombre en declaraciones CSS. Las vistas deben usar los tokens
 * semánticos (bg-primario, text-error…). Los comentarios de Blade no se analizan.
 */
final class VerificadorEstilos
{
    /** Directorios (relativos a la raíz analizada) que no se analizan: los componentes definen el sistema. */
    public const EXCLUSIONES = ['components'];

    /** Paletas de color por defecto de Tailwind 4 (incluidas las añadidas en la 4.2). */
    private const PALETAS = 'slate|gray|zinc|neutral|stone|mauve|olive|mist|taupe|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose';

    /** Prefijos de utilidades de Tailwind que reciben un color. */
    private const UTILIDADES = 'bg|text|border(?:-[xytrblse])?|outline|ring(?:-offset)?|inset-ring|divide|fill|stroke|from|via|to|decoration|accent|caret|placeholder|shadow|inset-shadow|drop-shadow|text-shadow';

    /** Propiedades CSS que reciben un color. */
    private const PROPIEDADES = 'color|background(?:-color)?|border(?:-(?:top|right|bottom|left|block|inline)(?:-(?:start|end))?)?(?:-color)?|outline(?:-color)?|fill|stroke|stop-color|flood-color|lighting-color|accent-color|caret-color|column-rule(?:-color)?|text-decoration(?:-color)?|text-emphasis-color|(?:box|text)-shadow|--[\w-]+';

    /** Colores con nombre de CSS (sin transparent ni currentColor, que no son colores de la paleta). */
    private const NOMBRES = 'aliceblue|antiquewhite|aqua|aquamarine|azure|beige|bisque|black|blanchedalmond|blue|blueviolet|brown|burlywood|cadetblue|chartreuse|chocolate|coral|cornflowerblue|cornsilk|crimson|cyan|darkblue|darkcyan|darkgoldenrod|darkgray|darkgreen|darkgrey|darkkhaki|darkmagenta|darkolivegreen|darkorange|darkorchid|darkred|darksalmon|darkseagreen|darkslateblue|darkslategray|darkslategrey|darkturquoise|darkviolet|deeppink|deepskyblue|dimgray|dimgrey|dodgerblue|firebrick|floralwhite|forestgreen|fuchsia|gainsboro|ghostwhite|gold|goldenrod|gray|green|greenyellow|grey|honeydew|hotpink|indianred|indigo|ivory|khaki|lavender|lavenderblush|lawngreen|lemonchiffon|lightblue|lightcoral|lightcyan|lightgoldenrodyellow|lightgray|lightgreen|lightgrey|lightpink|lightsalmon|lightseagreen|lightskyblue|lightslategray|lightslategrey|lightsteelblue|lightyellow|lime|limegreen|linen|magenta|maroon|mediumaquamarine|mediumblue|mediumorchid|mediumpurple|mediumseagreen|mediumslateblue|mediumspringgreen|mediumturquoise|mediumvioletred|midnightblue|mintcream|mistyrose|moccasin|navajowhite|navy|oldlace|olive|olivedrab|orange|orangered|orchid|palegoldenrod|palegreen|paleturquoise|palevioletred|papayawhip|peachpuff|peru|pink|plum|powderblue|purple|rebeccapurple|red|rosybrown|royalblue|saddlebrown|salmon|sandybrown|seagreen|seashell|sienna|silver|skyblue|slateblue|slategray|slategrey|snow|springgreen|steelblue|tan|teal|thistle|tomato|turquoise|violet|wheat|white|whitesmoke|yellow|yellowgreen';

    private const HEX = '#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3,4})(?![\w-])';

    /**
     * @return array<string, string> tipo => patrón
     */
    private function patrones(): array
    {
        return [
            // bg-blue-700, hover:text-white, border-x-slate-300/50…
            InfraccionEstilo::PALETA => '/(?<![\w-])(?:'.self::UTILIDADES.')-(?:(?:'.self::PALETAS.')-(?:50|[1-9]00|950)|white|black)(?:\/\d{1,3})?(?![\w-])/',
            // bg-[#1d4ed8], [color:#fff], style="color: #fff", fill="#000"
            InfraccionEstilo::HEXADECIMAL => '/(?:\[|(?<![\w-])(?:'.self::PROPIEDADES.')\s*:\s*[^;"\'}\]]*?|(?<![\w-])(?:fill|stroke|color|bgcolor|stop-color)\s*=\s*["\'])'.self::HEX.'/i',
            // rgb(…), rgba(…), hsl(…), oklch(…)… pero no $objeto->color(…) ni Clase::rgb(…)
            InfraccionEstilo::FUNCION => '/(?<![\w$.\-])(?<!->)(?<!::)(?:rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(/i',
            // style="color: red", [background:white], border: 1px solid navy
            InfraccionEstilo::NOMBRE => '/(?<![\w-])(?:'.self::PROPIEDADES.')\s*:\s*[^;"\'}\]]*?(?<![\w-])(?:'.self::NOMBRES.')(?![\w-])/i',
        ];
    }

    /**
     * Analiza el contenido de una vista.
     *
     * @return list<InfraccionEstilo>
     */
    public function analizar(string $contenido, string $archivo): array
    {
        $contenido = $this->sinComentarios($contenido);
        $infracciones = [];

        foreach ($this->patrones() as $tipo => $patron) {
            preg_match_all($patron, $contenido, $coincidencias, PREG_OFFSET_CAPTURE);

            foreach ($coincidencias[0] as [$fragmento, $posicion]) {
                if ($tipo === InfraccionEstilo::PALETA) {
                    [$fragmento, $posicion] = $this->conVariantes($contenido, $fragmento, $posicion);
                }

                $linea = substr_count($contenido, "\n", 0, $posicion) + 1;
                $infracciones[] = new InfraccionEstilo($archivo, $linea, $tipo, trim($fragmento));
            }
        }

        usort($infracciones, fn (InfraccionEstilo $a, InfraccionEstilo $b) => $a->linea <=> $b->linea);

        return $infracciones;
    }

    /**
     * Analiza todas las vistas *.blade.php de un directorio, salvo las de EXCLUSIONES.
     *
     * @param  string  $raiz  directorio que se analiza
     * @param  string  $base  directorio respecto al que se escriben las rutas del resultado
     * @return list<InfraccionEstilo>
     *
     * @throws InvalidArgumentException si el directorio no existe
     */
    public function analizarDirectorio(string $raiz, string $base): array
    {
        if (! is_dir($raiz)) {
            throw new InvalidArgumentException("No existe el directorio de vistas {$raiz}.");
        }

        $raiz = rtrim($raiz, '/');
        $infracciones = [];

        foreach ($this->vistas($raiz) as $ruta) {
            $infracciones[] = $this->analizar((string) file_get_contents($ruta), $this->relativa($ruta, $base));
        }

        return array_merge(...$infracciones);
    }

    /**
     * @return list<string>
     */
    private function vistas(string $raiz): array
    {
        $vistas = [];
        $iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, RecursiveDirectoryIterator::SKIP_DOTS));

        /** @var SplFileInfo $archivo */
        foreach ($iterador as $archivo) {
            $ruta = $archivo->getPathname();

            if ($archivo->isFile() && str_ends_with($ruta, '.blade.php') && ! $this->estaExcluida($ruta, $raiz)) {
                $vistas[] = $ruta;
            }
        }

        sort($vistas);

        return $vistas;
    }

    private function estaExcluida(string $ruta, string $raiz): bool
    {
        foreach (self::EXCLUSIONES as $exclusion) {
            if (str_starts_with($ruta, $raiz.'/'.$exclusion.'/')) {
                return true;
            }
        }

        return false;
    }

    private function relativa(string $ruta, string $base): string
    {
        $base = rtrim($base, '/').'/';

        return str_starts_with($ruta, $base) ? substr($ruta, strlen($base)) : $ruta;
    }

    /**
     * Amplía la clase hacia la izquierda con sus variantes (hover:, sm:focus-visible:, [&_td]:…) para el informe.
     *
     * @return array{0: string, 1: int}
     */
    private function conVariantes(string $contenido, string $fragmento, int $posicion): array
    {
        $inicio = $posicion;

        while ($inicio > 0 && preg_match('/[^\s"\'`,(]/', $contenido[$inicio - 1]) === 1) {
            $inicio--;
        }

        return [substr($contenido, $inicio, $posicion - $inicio).$fragmento, $inicio];
    }

    /** Sustituye los comentarios de Blade por saltos de línea, para no analizarlos sin mover los números de línea. */
    private function sinComentarios(string $contenido): string
    {
        return (string) preg_replace_callback(
            '/\{\{--.*?--\}\}/s',
            fn (array $comentario) => str_repeat("\n", substr_count($comentario[0], "\n")),
            $contenido,
        );
    }
}
