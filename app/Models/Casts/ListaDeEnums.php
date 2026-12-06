<?php

namespace App\Models\Casts;

use BackedEnum;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Lista de enums guardada como array nativo de MongoDB con sus valores (spec 003, research D-15).
 * Los casts de enums de Laravel para colecciones guardan JSON en una cadena; aquí se guarda una
 * lista real, que se puede consultar e indexar. Uso: `'dominios' => ListaDeEnums::class.':'.DominioDesempeno::class`.
 *
 * @implements CastsAttributes<list<BackedEnum>, list<BackedEnum|string>>
 */
class ListaDeEnums implements CastsAttributes
{
    /**
     * @param  class-string<BackedEnum>  $enum
     */
    public function __construct(private readonly string $enum)
    {
        if (! is_subclass_of($enum, BackedEnum::class)) {
            throw new InvalidArgumentException("{$enum} no es un enum respaldado.");
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return list<BackedEnum>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        if (! is_iterable($value)) {
            return [];
        }

        $enum = $this->enum;
        $lista = [];

        foreach ($value as $elemento) {
            $lista[] = $elemento instanceof BackedEnum ? $elemento : $enum::from($elemento);
        }

        return $lista;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, list<int|string>>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        $enum = $this->enum;
        $valores = [];

        foreach (is_iterable($value) ? $value : [] as $elemento) {
            $valores[] = $elemento instanceof BackedEnum ? $elemento->value : $enum::from($elemento)->value;
        }

        return [$key => array_values(array_unique($valores))];
    }
}
