<?php

namespace App\Services\Acceso;

use App\Models\User;
use App\Services\Acceso\Auditoria\Auditoria;
use App\Services\Acceso\Auditoria\ElementoAuditado;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Registra en la bitácora los accesos denegados (spec 002, FR-021; research D-16).
 *
 * `anotar()` se engancha a `Gate::after` y solo recuerda, en la petición, la última habilidad
 * denegada y su recurso: no escribe nada, porque los `@can` de las vistas no son intentos de acceso.
 * `registrar()` se engancha al manejador de excepciones y escribe la entrada solo cuando la
 * denegación termina en una respuesta 403/404.
 */
class RegistroDenegaciones
{
    private const ATRIBUTO = 'acceso.denegacion';

    public function __construct(private readonly Auditoria $auditoria) {}

    /**
     * @param  array<array-key, mixed>  $argumentos
     */
    public function anotar(?User $usuario, string $habilidad, mixed $resultado, array $argumentos): void
    {
        $permitido = $resultado === true || ($resultado instanceof Response && $resultado->allowed());

        if (! $permitido) {
            request()->attributes->set(self::ATRIBUTO, ['habilidad' => $habilidad, 'recurso' => $argumentos[0] ?? null]);
        }
    }

    /** Callback `renderable`: devuelve siempre null para que Laravel pinte la respuesta normal. */
    public function registrar(HttpException $excepcion, Request $peticion): null
    {
        if (! $excepcion->getPrevious() instanceof AuthorizationException) {
            return null;
        }

        /** @var array{habilidad: string, recurso: mixed}|null $anotacion */
        $anotacion = $peticion->attributes->get(self::ATRIBUTO);

        try {
            $this->auditoria->registrar(
                'acceso.denegado',
                'Acceso denegado',
                $this->elemento($anotacion['recurso'] ?? null),
                datos: [
                    'habilidad' => $anotacion['habilidad'] ?? null,
                    'ruta' => $peticion->path(),
                    'metodo' => $peticion->method(),
                    'codigo' => $excepcion->getStatusCode(),
                ],
            );
        } catch (Throwable $error) {
            // La denegación se responde igual; el fallo de la bitácora queda en el log (FR-030).
            Log::error('No se pudo registrar un acceso denegado en la bitácora.', ['excepcion' => $error]);
        }

        return null;
    }

    private function elemento(mixed $recurso): ?ElementoAuditado
    {
        if ($recurso instanceof User) {
            return ElementoAuditado::deUsuario($recurso);
        }

        if ($recurso instanceof Model && $recurso->exists) {
            $id = (string) $recurso->getKey();
            $nombre = $recurso->getAttribute('nombre') ?? $recurso->getAttribute('name');

            return new ElementoAuditado(class_basename($recurso), $id, is_string($nombre) ? $nombre : $id);
        }

        return null;
    }
}
