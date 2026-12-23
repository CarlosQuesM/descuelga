<?php

namespace App\Enums;

/**
 * El orden de los casos es el recorrido normal de un asunto y así se pinta en la ficha.
 */
enum EstadoExpediente: string
{
    case Preparacion = 'preparacion';
    case Presentado = 'presentado';
    case Senalado = 'senalado';
    case Resuelto = 'resuelto';
    case Cerrado = 'cerrado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Preparacion => 'En preparación',
            self::Presentado => 'Presentado',
            self::Senalado => 'Con fecha de juicio',
            self::Resuelto => 'Resuelto',
            self::Cerrado => 'Cerrado',
        };
    }

    public function posicion(): int
    {
        return array_search($this, self::cases(), true);
    }
}
