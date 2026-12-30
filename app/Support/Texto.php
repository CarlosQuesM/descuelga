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
     * Los móviles enseñan "+34 600 000 014" y en la ficha pone "600 000 014": el prefijo sobra para buscar.
     *
     * Sin el signo +, solo se quita si detrás hay un teléfono entero: "34" también puede ser parte de otro número.
     */
    public static function sinPrefijo(string $texto): string
    {
        return preg_replace(['/\+\s*34\)?[\s.-]*(?=\d)/', '~(?<![\d/])(?:00)?34[\s.-]*(?=[6-9](?:[\s.-]?\d){8}(?!\d))~'], '', $texto);
    }

    /**
     * "Rótulos Marea, S. L." al final de una frase no lleva otro punto detrás.
     */
    public static function sinPuntoDoble(string $texto): string
    {
        return preg_replace('/(?<!\.)\.\.(?!\.)/', '.', $texto);
    }
}
