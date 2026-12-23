<?php

namespace App\Enums;

enum Jurisdiccion: string
{
    case Civil = 'civil';
    case Laboral = 'laboral';
    case Penal = 'penal';
    case Familia = 'familia';
    case Mercantil = 'mercantil';
    case Administrativo = 'administrativo';

    public function etiqueta(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Color de la pestaña de la carpetilla.
     */
    public function color(): string
    {
        return match ($this) {
            self::Civil => '#8db4d9',
            self::Laboral => '#e0a63a',
            self::Penal => '#e09a92',
            self::Familia => '#bda9dc',
            self::Mercantil => '#8cc7ae',
            self::Administrativo => '#c2bc8c',
        };
    }
}
