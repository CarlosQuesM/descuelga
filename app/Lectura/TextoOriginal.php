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
        $buscadas = self::enPalabras($frase);
        $cuantas = count($buscadas);

        // Una o dos palabras sueltas estarían en cualquier documento y no demuestran nada.
        if ($cuantas < 4) {
            return null;
        }

        $i = self::posicion($buscadas, array_map(fn (array $palabra) => Texto::normalizar($palabra[0]), $this->palabras));

        if ($i === null) {
            return null;
        }

        [$ultima, $posicion] = $this->palabras[$i + $cuantas - 1];
        $inicio = $this->palabras[$i][1];

        return substr($this->texto, $inicio, $posicion + strlen($ultima) - $inicio);
    }

    /**
     * Las palabras de un texto, sin tildes, mayúsculas ni signos.
     *
     * @return list<string>
     */
    public static function enPalabras(string $texto): array
    {
        preg_match_all(self::PALABRA, $texto, $halladas);

        return array_map(Texto::normalizar(...), $halladas[0]);
    }

    /**
     * Dónde empiezan esas palabras, seguidas y en el mismo orden, o null si no están.
     *
     * @param  list<string>  $buscadas
     * @param  list<string>  $todas
     */
    public static function posicion(array $buscadas, array $todas): ?int
    {
        $cuantas = count($buscadas);

        for ($i = 0; $cuantas > 0 && $i <= count($todas) - $cuantas; $i++) {
            if ($todas[$i] === $buscadas[0] && array_slice($todas, $i, $cuantas) === $buscadas) {
                return $i;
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
        // Un título como "2. Precio y forma de pago" no tiene punto final: se separa de lo que viene detrás.
        $texto = preg_replace('/^\d{1,2}[.)]\s+\p{Lu}[^\n]{0,60}(?<![.,;:])\n(?=\p{Lu})/mu', "$0\0", $this->conSaltos);

        // El punto de "D." o "S. L." no termina la frase, salvo que la línea acabe ahí.
        $frases = preg_split('/\0|\n(?=\d{1,2}[.)]\s+\p{Lu})|[.;]\K\n(?=[\p{Lu}\[])|(?<!\b\p{L})[.;]\K\s+(?=[\p{Lu}\[])/u', $texto);

        return array_map(self::enUnaLinea(...), $frases);
    }

    /**
     * Un texto escrito por la IA no se puede comprobar palabra por palabra, pero sus fechas y sus horas sí.
     */
    public function respaldaFechas(string $texto): bool
    {
        return array_diff(Fechas::completas($texto), Fechas::completas($this->texto)) === []
            && array_diff(Fechas::diasYMeses($texto), Fechas::diasYMeses($this->texto)) === []
            && array_diff(Fechas::horas($texto), Fechas::horas($this->texto)) === [];
    }

    /**
     * Todas las cifras del texto (importes, plazos, artículos...) tienen que estar en el documento.
     */
    public function respaldaCifras(string $texto): bool
    {
        return array_diff(self::cifras($texto), self::cifras($this->texto)) === [];
    }

    /**
     * "1.250,00" y "1250" son la misma cifra. El número de una marca como [CLIENTE_1] no cuenta.
     *
     * @return list<string>
     */
    private static function cifras(string $texto): array
    {
        preg_match_all('/\d+(?:[.,]\d+)*/', preg_replace('/\[[A-Z]+_\d+\]/', '', $texto), $halladas);

        return array_map(fn (string $cifra) => ltrim(str_replace(['.', ','], '', preg_replace('/,0+$/', '', $cifra)), '0'), $halladas[0]);
    }

    private static function enUnaLinea(string $texto): string
    {
        return trim(preg_replace('/\s+/u', ' ', $texto));
    }
}
