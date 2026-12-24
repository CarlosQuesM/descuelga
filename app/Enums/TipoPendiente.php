<?php

namespace App\Enums;

enum TipoPendiente: string
{
    case Plazo = 'plazo';
    case Vista = 'vista';
    case Tarea = 'tarea';
    case Pedir = 'pedir';
    case Promesa = 'promesa';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Plazo => 'Plazo',
            self::Vista => 'Vista o juicio',
            self::Tarea => 'Tarea',
            self::Pedir => 'Pedir al cliente',
            self::Promesa => 'Promesa al cliente',
        };
    }
}
