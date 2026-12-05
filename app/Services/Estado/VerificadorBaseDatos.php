<?php

namespace App\Services\Estado;

/**
 * Comprueba si la base de datos responde (D-10). La interfaz permite probar
 * el caso "no disponible" sin detener MongoDB.
 */
interface VerificadorBaseDatos
{
    public function verificar(): EstadoDependencia;
}
