<?php

namespace App\Lectura;

use RuntimeException;

/**
 * El documento no se puede leer. El mensaje se le enseña tal cual al abogado.
 */
class LecturaImposible extends RuntimeException {}
