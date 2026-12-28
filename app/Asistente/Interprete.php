<?php

namespace App\Asistente;

use App\Lectura\Groq;
use App\Lectura\IaNoDisponible;
use App\Support\Texto;

/**
 * Entiende qué se pregunta. Si la IA no está, lo intenta con unas palabras clave.
 */
class Interprete
{
    /** En orden: la primera que encaja, gana. Son principios de palabra. */
    private const CLAVES = [
        [Consulta::SinRevisar, ['sin revisar', 'sin leer']],
        [Consulta::VencePronto, ['vence pronto', 'esta semana', 'vence hoy']],
        [Consulta::Contacto, ['telefono', 'movil', 'correo', 'email', 'direccion', 'nif', 'dni', 'vive']],
        [Consulta::Pedir, ['traer', 'trae', 'falta', 'entregar', 'pedirle']],
        [Consulta::Fechas, ['juicio', 'vista', 'audiencia', 'senalamiento']],
        [Consulta::Pendientes, ['pendiente', 'plazo', 'vence', 'tarea', 'promet', 'promesa']],
        [Consulta::Expedientes, ['expediente', 'asunto', 'caso', 'abiert', 'cerrad']],
        [Consulta::Archivos, ['archivo', 'documento', 'papeles', 'pdf']],
        [Consulta::Historial, ['llamo', 'llamada', 'hablamos', 'historial', 'ultim', 'paso']],
        [Consulta::Contar, ['contar', 'decirle', 'como va', 'como esta', 'situacion', 'estado', 'fase']],
    ];

    public function __construct(private Groq $groq) {}

    /**
     * @param  string  $pregunta  Con los nombres ya tapados
     */
    public function entender(string $pregunta): Interpretacion
    {
        try {
            $respuesta = $this->groq->entender($pregunta);
        } catch (IaNoDisponible) {
            return $this->porPalabras($pregunta) ?? new Interpretacion(Consulta::Buscar, palabras: ClienteEnTexto::sinRelleno(preg_replace('/\[CLIENTE_1\]/', '', $pregunta)));
        }

        return new Interpretacion(
            Consulta::from($respuesta['consulta']),
            $respuesta['estado'] === 'todos' ? null : $respuesta['estado'],
            array_values(array_filter($respuesta['palabras'], fn (string $palabra) => ! str_contains($palabra, 'CLIENTE_'))),
        );
    }

    public function porPalabras(string $pregunta): ?Interpretacion
    {
        $texto = ' '.Texto::normalizar($pregunta);

        foreach (self::CLAVES as [$consulta, $claves]) {
            foreach ($claves as $clave) {
                if (str_contains($texto, " {$clave}")) {
                    return new Interpretacion($consulta, match (true) {
                        str_contains($texto, ' abiert') => 'abiertos',
                        str_contains($texto, ' cerrad') => 'cerrados',
                        default => null,
                    });
                }
            }
        }

        return null;
    }
}
