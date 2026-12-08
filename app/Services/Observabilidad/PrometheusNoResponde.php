<?php

namespace App\Services\Observabilidad;

use RuntimeException;

/** Prometheus no respondió a tiempo o rechazó la conexión. */
final class PrometheusNoResponde extends RuntimeException {}
