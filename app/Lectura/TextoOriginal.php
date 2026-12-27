<?php

namespace App\Lectura;

use App\Support\Texto;

/**
 * El texto del documento, para comprobar si una frase está de verdad en él.
 */
class TextoOriginal
{
    /** Una marca como [CLIENTE_1] cuenta como una sola palabra. */
    private const PALABRA = '/\[[A-Z]+_\d+\]|[\p{L}\p{N}]+/u';

    /** En una frase más larga cuesta encontrar el dato: se enseña solo el trozo. */
    private const FRASE_MAXIMA = 400;

    private string $texto;

    /** @var list<array{string, int}> Cada palabra sin tildes ni mayúsculas, y dónde empieza. */
    private array $palabras;

    public function __construct(private string $conSaltos)
    {
        $this->texto = self::enUnaLinea($conSaltos);
        preg_match_all(self::PALABRA, $this->texto, $halladas, PREG_OFFSET_CAPTURE);
        $this->palabras = $halladas[0];
    }

    /**
     * Devuelve la frase tal como está escrita en el documento, o null si no está.
     *
     * No importan las tildes, las mayúsculas, los signos ni los saltos de línea; las palabras y su orden, sí.
     */
    public function buscar(string $frase): ?string
    {
        preg_match_all(self::PALABRA, $frase, $halladas);
        $buscadas = array_map(Texto::normalizar(...), $halladas[0]);
        $cuantas = count($buscadas);

        // Una o dos palabras sueltas estarían en cualquier documento y no demuestran nada.
        if ($cuantas < 4) {
            return null;
        }

        $delDocumento = array_map(fn (array $palabra) => Texto::normalizar($palabra[0]), $this->palabras);

        for ($i = 0; $i <= count($delDocumento) - $cuantas; $i++) {
            if (array_slice($delDocumento, $i, $cuantas) === $buscadas) {
                [$ultima, $posicion] = $this->palabras[$i + $cuantas - 1];
                $inicio = $this->palabras[$i][1];

                return substr($this->texto, $inicio, $posicion + strlen($ultima) - $inicio);
            }
        }

        return null;
    }

    /**
     * La frase entera donde está ese trozo, para que se entienda sin abrir el documento.
     */
    public function fraseDe(string $trozo): string
    {
        foreach ($this->frases() as $frase) {
            if (str_contains($frase, $trozo) && mb_strlen($frase) <= self::FRASE_MAXIMA) {
                return $frase;
            }
        }

        return $trozo;
    }

    /**
     * @return list<string>
     */
    public function frases(): array
    {
        // El punto de "D." o "S. L." no termina la frase, salvo que la línea acabe ahí.
        $frases = preg_split('/[.;]\K\n(?=[\p{Lu}\[])|(?<!\b\p{L})[.;]\K\s+(?=[\p{Lu}\[])/u', $this->conSaltos);

        return array_map(self::enUnaLinea(...), $frases);
    }

    public function completo(): string
    {
        return $this->texto;
    }

    private static function enUnaLinea(string $texto): string
    {
        return trim(preg_replace('/\s+/u', ' ', $texto));
    }
}
