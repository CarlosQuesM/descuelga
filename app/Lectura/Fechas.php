<?php

namespace App\Lectura;

use App\Support\Texto;

/**
 * Encuentra las fechas y las horas escritas en un texto. Sirve para comprobar lo que dice la IA.
 */
class Fechas
{
    private const MESES = [
        'enero' => 1, 'febrero' => 2, 'marzo' => 3, 'abril' => 4, 'mayo' => 5, 'junio' => 6, 'julio' => 7,
        'agosto' => 8, 'septiembre' => 9, 'setiembre' => 9, 'octubre' => 10, 'noviembre' => 11, 'diciembre' => 12,
    ];

    /**
     * Fechas con día, mes y año, en el formato 2027-02-18.
     *
     * @return list<string>
     */
    public static function completas(string $texto): array
    {
        $fechas = [];

        preg_match_all('/(?<!\d)(\d{1,2})\s+de\s+('.self::meses().')\s+del?\s+(\d{4})(?!\d)/iu', $texto, $conLetras, PREG_SET_ORDER);
        foreach ($conLetras as [, $dia, $mes, $anio]) {
            $fechas[] = self::fecha((int) $anio, self::MESES[Texto::normalizar($mes)], (int) $dia);
        }

        preg_match_all('/(?<!\d)(\d{1,2})([\/.-])(\d{1,2})\2(\d{4})(?!\d)/', $texto, $conCifras, PREG_SET_ORDER);
        foreach ($conCifras as [, $dia, , $mes, $anio]) {
            $fechas[] = self::fecha((int) $anio, (int) $mes, (int) $dia);
        }

        preg_match_all('/(?<!\d)(\d{4})-(\d{2})-(\d{2})(?!\d)/', $texto, $alReves, PREG_SET_ORDER);
        foreach ($alReves as [, $anio, $mes, $dia]) {
            $fechas[] = self::fecha((int) $anio, (int) $mes, (int) $dia);
        }

        return array_values(array_unique(array_filter($fechas)));
    }

    /**
     * Días y meses, aunque falte el año: "18 de febrero" es 02-18.
     *
     * @return list<string>
     */
    public static function diasYMeses(string $texto): array
    {
        $dias = array_map(fn (string $fecha) => substr($fecha, 5), self::completas($texto));

        preg_match_all('/(?<!\d)(\d{1,2})\s+de\s+('.self::meses().')(?!\p{L})/iu', $texto, $sueltos, PREG_SET_ORDER);
        foreach ($sueltos as [, $dia, $mes]) {
            $dias[] = sprintf('%02d-%02d', self::MESES[Texto::normalizar($mes)], $dia);
        }

        return array_values(array_unique($dias));
    }

    /**
     * Horas en el formato 10:15. Con punto o coma tiene que decir "a las" o "horas", para no confundirlas con otra cifra.
     *
     * @return list<string>
     */
    public static function horas(string $texto): array
    {
        preg_match_all('/(?<![\d.,:\/-])(las?\s+)?(\d{1,2})(?:([:.,])(\d{2}))?(?![\d:\/]|[.,]\d)(\s*(?:horas?|h)(?!\p{L}))?(\s+de\s+la\s+(?:tarde|noche))?/iu', $texto, $halladas, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        $horas = [];
        foreach ($halladas as [, $a, $hora, $signo, $minutos, $sufijo, $tarde]) {
            $esHora = $signo === ':' || ($signo !== null && ($a || $sufijo)) || ($signo === null && $a && ($sufijo || $tarde));

            if ($esHora) {
                $hora = (int) $hora + ($tarde && $hora < 12 ? 12 : 0);

                if ($hora <= 23 && $minutos <= 59) {
                    $horas[] = sprintf('%02d:%02d', $hora, $minutos);
                }
            }
        }

        return array_values(array_unique($horas));
    }

    /**
     * "Antes del 5 de febrero" no incluye el día 5: el último día es el 4.
     */
    public static function diceAntesDe(string $frase, string $fecha): bool
    {
        preg_match_all('/antes\s+del?\s+(?:pr[oó]ximo\s+)?(?:d[ií]a\s+)?(.{8,30})/iu', $frase, $halladas);

        foreach ($halladas[1] as $resto) {
            if ((self::completas($resto)[0] ?? null) === $fecha) {
                return true;
            }
        }

        return false;
    }

    private static function fecha(int $anio, int $mes, int $dia): ?string
    {
        return checkdate($mes, $dia, $anio) ? sprintf('%04d-%02d-%02d', $anio, $mes, $dia) : null;
    }

    private static function meses(): string
    {
        return implode('|', array_keys(self::MESES));
    }
}
