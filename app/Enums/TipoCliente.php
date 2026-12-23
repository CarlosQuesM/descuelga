<?php

namespace App\Enums;

enum TipoCliente: string
{
    case Persona = 'persona';
    case Empresa = 'empresa';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Persona => 'Persona',
            self::Empresa => 'Empresa',
        };
    }
}
