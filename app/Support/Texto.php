<?php

namespace App\Support;

use Illuminate\Support\Str;

class Texto
{
    /**
     * Deja solo letras sin tilde, números y espacios: "Martín, S. L." pasa a "martin s l".
     */
    public static function normalizar(?string $texto): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii((string) $texto))));
    }

    /**
     * Igual, pero todo junto. Para teléfonos y NIF, que cada uno escribe con espacios distintos.
     */
    public static function compactar(?string $texto): string
    {
        return str_replace(' ', '', self::normalizar($texto));
    }

    /**
     * "Rótulos Marea, S. L." al final de una frase no lleva otro punto detrás.
     */
    public static function sinPuntoDoble(string $texto): string
    {
        return preg_replace('/(?<!\.)\.\.(?!\.)/', '.', $texto);
    }
}
