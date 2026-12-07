<?php

namespace App\Services\Inicio;

use InvalidArgumentException;

/**
 * Cuadrante de la matriz de poder e interés de un interesado (spec 004, FR-012; research D-03, D-13).
 *
 * Se calcula a partir del poder y el interés (1 a 5) y no se guarda. Vive en el área Inicio y no en
 * `app/Models/Enums/`, que es contrato de la spec 003.
 */
enum CuadranteInteresado: string
{
    case GestionarDeCerca = 'gestionar_de_cerca';
    case MantenerSatisfecho = 'mantener_satisfecho';
    case MantenerInformado = 'mantener_informado';
    case Monitorear = 'monitorear';

    /** Desde este valor de la escala de 1 a 5, el poder o el interés son altos (D-03). */
    public const UMBRAL_ALTO = 3;

    public const NIVEL_MINIMO = 1;

    public const NIVEL_MAXIMO = 5;

    public static function deNiveles(int $poder, int $interes): self
    {
        foreach (['poder' => $poder, 'interés' => $interes] as $nombre => $nivel) {
            if ($nivel < self::NIVEL_MINIMO || $nivel > self::NIVEL_MAXIMO) {
                throw new InvalidArgumentException("El {$nombre} debe estar entre 1 y 5; se recibió {$nivel}.");
            }
        }

        $poderAlto = $poder >= self::UMBRAL_ALTO;
        $interesAlto = $interes >= self::UMBRAL_ALTO;

        return match (true) {
            $poderAlto && $interesAlto => self::GestionarDeCerca,
            $poderAlto => self::MantenerSatisfecho,
            $interesAlto => self::MantenerInformado,
            default => self::Monitorear,
        };
    }

    /**
     * Orden de la matriz clásica, el mismo en que se ve: fila de poder alto y, en cada fila, de
     * interés bajo a alto (D-13). El orden del HTML sigue al visual.
     *
     * @return list<self>
     */
    public static function ordenMatriz(): array
    {
        return [self::MantenerSatisfecho, self::GestionarDeCerca, self::Monitorear, self::MantenerInformado];
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::GestionarDeCerca => 'Gestionar de cerca',
            self::MantenerSatisfecho => 'Mantener satisfecho',
            self::MantenerInformado => 'Mantener informado',
            self::Monitorear => 'Monitorear',
        };
    }

    public function ejes(): string
    {
        return 'Poder '.($this->poderAlto() ? 'alto' : 'bajo').' · Interés '.($this->interesAlto() ? 'alto' : 'bajo');
    }

    /** Regla en palabras, para la ayuda del formulario (D-14). */
    public function regla(): string
    {
        $alto = '3 o más';
        $bajo = '1 o 2';

        return 'Poder '.($this->poderAlto() ? $alto : $bajo).' e interés '.($this->interesAlto() ? $alto : $bajo);
    }

    public function estrategiaRecomendada(): string
    {
        return match ($this) {
            self::GestionarDeCerca => 'Involucrarlo de forma activa y consultarlo en las decisiones clave.',
            self::MantenerSatisfecho => 'Mantenerlo satisfecho con información ejecutiva y consultarlo antes de los cambios importantes.',
            self::MantenerInformado => 'Mantenerlo informado del avance y escuchar sus aportes.',
            self::Monitorear => 'Monitorearlo con comunicaciones generales, sin sobrecargarlo.',
        };
    }

    private function poderAlto(): bool
    {
        return in_array($this, [self::GestionarDeCerca, self::MantenerSatisfecho], true);
    }

    private function interesAlto(): bool
    {
        return in_array($this, [self::GestionarDeCerca, self::MantenerInformado], true);
    }
}
