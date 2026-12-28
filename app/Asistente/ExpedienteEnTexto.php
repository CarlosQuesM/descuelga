<?php

namespace App\Asistente;

use App\Models\Expediente;
use App\Support\Texto;
use Illuminate\Support\Collection;

/**
 * Busca de qué expediente de un cliente se habla: "sobre el despido", "¿cómo va lo de Talleres Lomar?", "el laboral".
 *
 * No usa IA: compara lo escrito con los expedientes de ese cliente.
 */
class ExpedienteEnTexto
{
    /** Piden que se hable del expediente, sin preguntar nada más concreto. */
    private const HABLAR = [
        'como', 'contarle', 'cuentame', 'decir', 'decirle', 'digo', 'esta', 'estado', 'explicame', 'fase', 'habla', 'hablame', 'hablemos',
        'puedo', 'punto', 'resume', 'resumen', 'resumeme', 'saber', 'situacion', 'va',
    ];

    /**
     * @param  Collection<int, Expediente>  $expedientes  Ninguno, uno, o varios si lo escrito no lo aclara
     * @param  bool  $nadaMas  Solo lo nombra: no pregunta nada concreto
     */
    private function __construct(public Collection $expedientes, public bool $nadaMas) {}

    /**
     * @param  Collection<int, Expediente>  $expedientes  Los del cliente
     * @param  list<string>  $palabras  Lo escrito, sin el nombre del cliente y sin relleno
     */
    public static function de(Collection $expedientes, array $palabras): self
    {
        $aciertos = $expedientes->map(fn (Expediente $expediente) => self::comunes($expediente, $palabras));
        $mejor = $aciertos->map(fn (array $comunes) => count($comunes))->max() ?? 0;

        if ($mejor === 0) {
            return new self(collect(), false);
        }

        $elegidos = $aciertos->filter(fn (array $comunes) => count($comunes) === $mejor);

        return new self(
            $expedientes->filter(fn (Expediente $expediente, int $i) => $elegidos->has($i))->values(),
            self::noPreguntaMas(array_diff($palabras, ...$elegidos->values())),
        );
    }

    /**
     * Ya se sabe el expediente, por su número: ¿se pregunta algo más?
     *
     * @param  list<string>  $palabras
     */
    public static function soloLoNombra(Expediente $expediente, array $palabras): bool
    {
        return self::noPreguntaMas(array_diff($palabras, self::comunes($expediente, $palabras)));
    }

    /** @param  array<string>  $palabras */
    private static function noPreguntaMas(array $palabras): bool
    {
        return array_diff($palabras, self::HABLAR) === [];
    }

    /**
     * Las palabras que también están en el asunto, en la parte contraria o en la jurisdicción.
     *
     * @param  list<string>  $palabras
     * @return list<string>
     */
    private static function comunes(Expediente $expediente, array $palabras): array
    {
        $texto = ' '.Texto::normalizar("{$expediente->titulo} {$expediente->contrario} {$expediente->jurisdiccion->etiqueta()}");

        return array_values(array_filter($palabras, fn (string $palabra) => strlen($palabra) >= 4
            // "¿Cuándo es el juicio?" pregunta por la fecha aunque el asunto se llame "Juicio verbal".
            && $palabra !== 'juicio'
            // Sin importar el final: "despidos" encuentra "despido".
            && str_contains($texto, ' '.substr($palabra, 0, max(4, strlen($palabra) - 2)))));
    }
}
