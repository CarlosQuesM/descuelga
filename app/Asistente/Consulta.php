<?php

namespace App\Asistente;

use App\Support\Texto;

/**
 * Lo que sabe buscar el asistente. La IA solo elige una de estas: no ve los datos ni escribe la respuesta.
 */
enum Consulta: string
{
    case Expedientes = 'expedientes';
    case Contar = 'contar';
    case Fechas = 'fechas';
    case Pendientes = 'pendientes';
    case Pedir = 'pedir';
    case Historial = 'historial';
    case Archivos = 'archivos';
    case Contacto = 'contacto';
    case Buscar = 'buscar';
    case VencePronto = 'vence_pronto';
    case SinRevisar = 'sin_revisar';
    case Ninguna = 'ninguna';

    /**
     * La pregunta de su botón. Si se pulsa, se contesta sin gastar IA.
     */
    public function pregunta(): ?string
    {
        return match ($this) {
            self::Expedientes => '¿Qué expedientes tiene?',
            self::Contar => '¿Qué puedo contarle?',
            self::Fechas => '¿Cuándo es el juicio?',
            self::Pendientes => '¿Qué hay pendiente?',
            self::Pedir => '¿Qué tiene que traer?',
            self::Historial => '¿Qué es lo último?',
            self::VencePronto => '¿Qué vence pronto?',
            self::SinRevisar => '¿Qué hay sin revisar?',
            default => null,
        };
    }

    public static function dePregunta(string $texto): ?self
    {
        foreach (self::cases() as $consulta) {
            if ($consulta->pregunta() !== null && Texto::normalizar($consulta->pregunta()) === Texto::normalizar($texto)) {
                return $consulta;
            }
        }

        return null;
    }

    /**
     * Para qué sirve, explicado a la IA.
     */
    public function explicacion(): string
    {
        return match ($this) {
            self::Expedientes => 'qué expedientes, asuntos o casos hay, cuántos son o si están abiertos o cerrados',
            self::Contar => 'cómo va el asunto, en qué punto o fase está o qué se le puede decir al cliente',
            self::Fechas => 'cuándo es el juicio, la vista o la audiencia',
            self::Pendientes => 'qué tareas, plazos o promesas quedan por hacer. Si habla de dinero, no es esta: es "buscar"',
            self::Pedir => 'qué tiene que traer o entregar el cliente, o si falta algún papel suyo',
            self::Historial => 'qué ha pasado últimamente, cuándo se habló con el cliente o qué dijo',
            self::Archivos => 'qué archivos o documentos hay guardados',
            self::Contacto => 'teléfono, correo, dirección, NIF o cuándo llamarle',
            self::Buscar => 'algo concreto que puede estar escrito en las notas: un testigo, un perito, una llave... y todo lo que hable de dinero: pagos, cobros, deudas o provisiones',
            self::VencePronto => 'qué vence pronto en todo el despacho, sin hablar de un cliente',
            self::SinRevisar => 'qué notificaciones están sin revisar en todo el despacho',
            self::Ninguna => 'opiniones, pronósticos, consejos, leyes o cualquier cosa que no esté en las fichas',
        };
    }

    public function esDeTodoElDespacho(): bool
    {
        return $this === self::VencePronto || $this === self::SinRevisar;
    }
}
