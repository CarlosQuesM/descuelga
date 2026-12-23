<?php

namespace App\Enums;

enum TipoAnotacion: string
{
    case Nota = 'nota';
    case Llamada = 'llamada';
    case Avance = 'avance';

    public function etiqueta(): string
    {
        return ucfirst($this->value);
    }
}
