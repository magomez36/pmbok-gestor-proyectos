<?php

namespace Tests\Feature\Inicio\Soporte;

use App\Models\ActaConstitucion;
use App\Models\EntregableProyecto;
use App\Models\Proyecto;
use App\Models\RegistroAuditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use MongoDB\BSON\ObjectId;
use RuntimeException;

/**
 * Ayudas de los tests de la spec 004.
 */
final class Inicio
{
    public const CLAVE_ACTA = 'inicio.acta_constitucion';

    public const CLAVE_INTERESADOS = 'inicio.registro_interesados';

    /**
     * Datos validados de un acta, como los entrega GuardarActaRequest::datosValidados().
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function datosDeActa(array $cambios = []): array
    {
        return [
            'objetivo' => 'Digitalizar las admisiones para reducir el tiempo de respuesta a la mitad.',
            'justificacion' => 'El proceso en papel provoca retrasos y pérdida de expedientes.',
            'alcance_alto_nivel' => 'Formulario en línea, revisión de documentos y notificaciones.',
            'presupuesto_preliminar_centavos' => 4_500_050,
            'fecha_inicio_preliminar' => '2027-03-15',
            'fecha_fin_preliminar' => '2027-12-31',
            'patrocinador' => ['nombre' => 'Rosa Vega', 'cargo' => 'Vicerrectora académica', 'correo' => 'rosa.vega@universidad.edu.ec'],
            'supuestos' => ['El equipo de TI dedica dos personas.', 'Los usuarios clave participan en las pruebas.'],
            'restricciones' => ['La puesta en producción debe hacerse fuera de matrículas.'],
            ...$cambios,
        ];
    }

    /**
     * Datos del formulario del acta, como los envía el navegador.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function formularioDeActa(array $cambios = []): array
    {
        return [
            'objetivo' => 'Digitalizar las admisiones para reducir el tiempo de respuesta a la mitad.',
            'justificacion' => 'El proceso en papel provoca retrasos y pérdida de expedientes.',
            'alcance_alto_nivel' => 'Formulario en línea, revisión de documentos y notificaciones.',
            'presupuesto' => '45.000,50',
            'fecha_inicio_preliminar' => '2027-03-15',
            'fecha_fin_preliminar' => '2027-12-31',
            'patrocinador_nombre' => 'Rosa Vega',
            'patrocinador_cargo' => 'Vicerrectora académica',
            'patrocinador_correo' => 'rosa.vega@universidad.edu.ec',
            'supuestos' => "El equipo de TI dedica dos personas.\nLos usuarios clave participan en las pruebas.",
            'restricciones' => 'La puesta en producción debe hacerse fuera de matrículas.',
            ...$cambios,
        ];
    }

    /**
     * Datos del formulario de un interesado, como los envía el navegador.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    public static function formularioDeInteresado(array $cambios = []): array
    {
        return [
            'nombre' => 'Marta Ríos',
            'cargo' => 'Directora de admisiones',
            'organizacion' => 'Universidad',
            'correo' => 'marta.rios@universidad.edu.ec',
            'es_interno' => '1',
            'poder' => '5',
            'interes' => '4',
            'estrategia' => 'Reuniones quincenales y participación en las decisiones clave.',
            'es_patrocinador' => '0',
            ...$cambios,
        ];
    }

    /** Hace fallar toda escritura en la bitácora, como si MongoDB no respondiera. */
    public static function hacerFallarLaBitacora(): void
    {
        RegistroAuditoria::creating(fn () => throw new RuntimeException('MongoDB no responde'));
    }

    /** Hace fallar el último paso de la transacción: guardar el estado de un entregable de fase. */
    public static function hacerFallarLosEntregables(): void
    {
        EntregableProyecto::saving(fn () => throw new RuntimeException('MongoDB no responde'));
    }

    public static function entregableCompleto(Proyecto $proyecto, string $clave): bool
    {
        return (bool) EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('clave', $clave)->value('completado');
    }

    public static function entregable(Proyecto $proyecto, string $clave): ?EntregableProyecto
    {
        return EntregableProyecto::query()->where('proyecto_id', $proyecto->id)->where('clave', $clave)->first();
    }

    /** @return list<string> */
    public static function accionesRegistradas(): array
    {
        return RegistroAuditoria::query()->orderBy('ocurrido_en')->pluck('accion')->all();
    }

    public static function registro(string $accion): ?RegistroAuditoria
    {
        return RegistroAuditoria::query()->where('accion', $accion)->first();
    }

    /**
     * Documento del acta tal como está guardado en MongoDB, sin pasar por los casts.
     *
     * @return array<string, mixed>|null
     */
    public static function actaEnBruto(ActaConstitucion $acta): ?array
    {
        $documento = DB::connection('mongodb')->getMongoDB()->selectCollection('actas_constitucion')
            ->findOne(['_id' => new ObjectId($acta->id)], ['typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array']]);

        return $documento === null ? null : (array) $documento;
    }

    /** @return array<string, list<string>> */
    public static function errores(callable $accion): array
    {
        try {
            $accion();
        } catch (ValidationException $error) {
            return $error->errors();
        }

        return [];
    }
}
