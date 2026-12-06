<?php

namespace App\Services\Acceso\Auditoria;

use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Servicio de la bitácora de auditoría (spec 002, contracts/auditoria.md; research D-12).
 *
 * Lo usan todas las specs para registrar sus acciones. Resuelve solo el actor, la IP, el navegador
 * y la fecha, y protege los campos sensibles. No abre transacciones: participa en la de quien lo
 * llama, de modo que un fallo al escribir deshace también el cambio auditado (research D-14).
 */
class Auditoria
{
    public const VALOR_PROTEGIDO = '(valor protegido)';

    /** Fragmentos de nombre de campo cuyo valor nunca se guarda (FR-027). */
    private const FRAGMENTOS_SENSIBLES = ['password', 'contrasena', 'token', 'secret'];

    private const LONGITUD_NAVEGADOR = 255;

    /**
     * @param  list<Cambio>  $cambios
     * @param  array<string, mixed>  $datos  contexto adicional (sin secretos; los campos sensibles se protegen igualmente)
     */
    public function registrar(
        string $accion,
        string $descripcionAccion,
        ?ElementoAuditado $elemento = null,
        array $cambios = [],
        array $datos = [],
        ?string $proyectoId = null,
        ?string $correoIntentado = null,
    ): RegistroAuditoria {
        return RegistroAuditoria::query()->create([
            'ocurrido_en' => now(),
            'accion' => $accion,
            'descripcion_accion' => $descripcionAccion,
            ...$this->actor($correoIntentado),
            'elemento_tipo' => $elemento?->tipo,
            'elemento_id' => $elemento?->id,
            'elemento_descripcion' => $elemento?->descripcion,
            'proyecto_id' => $proyectoId,
            'cambios' => array_map(fn (Cambio $cambio) => $this->protegerCambio($cambio)->aArray(), $cambios),
            'datos' => $this->protegerDatos($datos),
        ]);
    }

    public static function esCampoSensible(string $campo): bool
    {
        return Str::contains(mb_strtolower($campo), self::FRAGMENTOS_SENSIBLES);
    }

    /**
     * @return array<string, string|null>
     */
    private function actor(?string $correoIntentado): array
    {
        $usuario = Auth::user();
        $peticion = $this->peticionWeb();
        $origen = [
            'ip' => $peticion?->ip(),
            'navegador' => $peticion?->userAgent() === null ? null : mb_substr($peticion->userAgent(), 0, self::LONGITUD_NAVEGADOR),
        ];

        if ($usuario instanceof User) {
            return [
                'actor_id' => (string) $usuario->getKey(),
                'actor_nombre' => $usuario->name,
                'actor_correo' => $usuario->email,
                'actor_rol' => $usuario->rol->value,
                ...$origen,
            ];
        }

        $esVisitante = $peticion !== null || $correoIntentado !== null;

        return [
            'actor_id' => null,
            'actor_nombre' => $esVisitante ? 'Visitante' : 'Sistema',
            'actor_correo' => $correoIntentado === null ? null : User::normalizarCorreo($correoIntentado),
            'actor_rol' => null,
            ...($esVisitante ? $origen : ['ip' => null, 'navegador' => null]),
        ];
    }

    /** La petición HTTP en curso, o null si la acción no viene de la web (consola, seeders). */
    private function peticionWeb(): ?Request
    {
        $peticion = request();

        return $peticion->route() !== null ? $peticion : null;
    }

    private function protegerCambio(Cambio $cambio): Cambio
    {
        return self::esCampoSensible($cambio->campo)
            ? new Cambio($cambio->campo, self::VALOR_PROTEGIDO, self::VALOR_PROTEGIDO)
            : $cambio;
    }

    /**
     * @param  array<array-key, mixed>  $datos
     * @return array<array-key, mixed>
     */
    private function protegerDatos(array $datos): array
    {
        $protegidos = [];

        foreach ($datos as $clave => $valor) {
            $protegidos[$clave] = match (true) {
                is_string($clave) && self::esCampoSensible($clave) => self::VALOR_PROTEGIDO,
                is_array($valor) => $this->protegerDatos($valor),
                default => Cambios::normalizar($valor),
            };
        }

        return $protegidos;
    }
}
