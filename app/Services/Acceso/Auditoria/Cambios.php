<?php

namespace App\Services\Acceso\Auditoria;

use BackedEnum;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use JsonSerializable;
use MongoDB\BSON\UTCDateTime;
use Stringable;
use UnitEnum;

/**
 * Calcula los cambios entre dos estados para la bitácora (contracts/auditoria.md).
 * Los valores se normalizan para guardarse: enums → valor, fechas → ISO 8601 UTC, objetos → texto o array.
 */
final class Cambios
{
    /**
     * @param  array<string, mixed>  $antes
     * @param  array<string, mixed>  $despues
     * @param  list<string>|null  $campos  campos a comparar; por defecto, todos los de los dos estados
     * @return list<Cambio>
     */
    public static function entre(array $antes, array $despues, ?array $campos = null): array
    {
        $campos ??= array_values(array_unique([...array_keys($antes), ...array_keys($despues)]));
        $cambios = [];

        foreach ($campos as $campo) {
            $anterior = self::normalizar($antes[$campo] ?? null);
            $nuevo = self::normalizar($despues[$campo] ?? null);

            if ($anterior !== $nuevo) {
                $cambios[] = new Cambio($campo, $anterior, $nuevo);
            }
        }

        return $cambios;
    }

    /**
     * Cambios del último save() de un modelo, sin `updated_at`.
     *
     * @return list<Cambio>
     */
    public static function delModelo(Model $modelo): array
    {
        $nuevos = $modelo->getChanges();
        unset($nuevos[$modelo->getUpdatedAtColumn() ?? 'updated_at']);

        return self::entre($modelo->getPrevious(), $nuevos, array_keys($nuevos));
    }

    public static function normalizar(mixed $valor): mixed
    {
        return match (true) {
            $valor === null, is_scalar($valor) => $valor,
            $valor instanceof BackedEnum => $valor->value,
            $valor instanceof UnitEnum => $valor->name,
            $valor instanceof UTCDateTime => self::fecha($valor->toDateTime()),
            $valor instanceof DateTimeInterface => self::fecha($valor),
            is_array($valor) => array_map(self::normalizar(...), $valor),
            $valor instanceof Stringable => (string) $valor,
            $valor instanceof JsonSerializable => self::normalizar($valor->jsonSerialize()),
            default => self::normalizar(get_object_vars($valor)),
        };
    }

    private static function fecha(DateTimeInterface $fecha): string
    {
        return CarbonImmutable::instance($fecha)->utc()->toIso8601ZuluString();
    }
}
