<?php

namespace App\Enums;

enum CategoriaDocumento: string
{
    case Notificacion = 'notificacion';
    case Escrito = 'escrito';
    case Resolucion = 'resolucion';
    case Contrato = 'contrato';
    case Prueba = 'prueba';
    case Identificacion = 'identificacion';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Notificacion => 'Notificación',
            self::Escrito => 'Escrito',
            self::Resolucion => 'Resolución',
            self::Contrato => 'Contrato',
            self::Prueba => 'Prueba',
            self::Identificacion => 'Identificación',
            self::Otro => 'Otro',
        };
    }
}
