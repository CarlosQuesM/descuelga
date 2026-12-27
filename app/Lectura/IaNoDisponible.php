<?php

namespace App\Lectura;

use RuntimeException;

/**
 * La IA no ha podido responder. No es grave: se buscan las fechas sin ella.
 */
class IaNoDisponible extends RuntimeException {}
