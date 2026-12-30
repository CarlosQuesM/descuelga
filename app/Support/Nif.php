<?php

namespace App\Support;

class Nif
{
    private const LETRAS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    /**
     * En un DNI o un NIE se comprueba la letra, que sale de dividir el número entre 23. En una empresa, solo la forma.
     */
    public static function esValido(string $nif): bool
    {
        if (preg_match('/^([XYZ]?)(\d{7,8})([A-Z])$/', $nif, $partes) && strlen($nif) === 9) {
            $numero = (int) (str_replace(['X', 'Y', 'Z'], ['0', '1', '2'], $partes[1]).$partes[2]);

            return self::LETRAS[$numero % 23] === $partes[3];
        }

        return preg_match('/^(?:[A-HJNP-SUVW]\d{7}[\dA-J]|[KLM]\d{7}[A-Z])$/', $nif) === 1;
    }
}
