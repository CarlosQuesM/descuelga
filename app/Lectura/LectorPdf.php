<?php

namespace App\Lectura;

use App\Enums\TipoArchivo;
use App\Models\Documento;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Page;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Saca el texto de un PDF. Las fotos y los escaneos no tienen texto: se avisa y no se envían a ningún sitio.
 */
class LectorPdf
{
    /**
     * @return list<string> El texto de cada página
     *
     * @throws LecturaImposible si no se puede leer
     */
    public static function leer(Documento $documento): array
    {
        if ($documento->tipo !== TipoArchivo::Pdf) {
            throw new LecturaImposible('De momento solo se puede leer el texto de los archivos PDF.');
        }

        return self::paginas($documento->contenido());
    }

    public static function texto(string $pdf): string
    {
        return self::unir(self::paginas($pdf));
    }

    /**
     * @param  list<string>  $paginas
     */
    public static function unir(array $paginas): string
    {
        return trim(implode("\n", $paginas));
    }

    /**
     * @return list<string> El texto de cada página, sin el encabezado ni el pie
     *
     * @throws LecturaImposible si no se puede leer
     */
    public static function paginas(string $pdf): array
    {
        $config = new Config;
        $config->setRetainImageContent(false); // Las imágenes no hacen falta y ocupan mucha memoria.

        try {
            $paginas = array_map(fn (Page $pagina) => $pagina->getText(), (new Parser([], $config))->parseContent($pdf)->getPages());
        } catch (Throwable $error) {
            throw new LecturaImposible('No se ha podido sacar el texto de este PDF. Puede estar dañado o protegido.', previous: $error);
        }

        $paginas = self::sinBordes(array_map(self::limpiar(...), $paginas));

        if (preg_match_all('/\p{L}/u', self::unir($paginas)) < 20) {
            throw new LecturaImposible('Este PDF no tiene texto. Seguramente es una foto o un escaneo.');
        }

        return $paginas;
    }

    /**
     * Quita espacios repetidos y caracteres raros. Los saltos de línea se quedan.
     */
    private static function limpiar(string $texto): string
    {
        return trim(preg_replace(['/[^\S\n]+/u', '/ ?\n ?/'], [' ', "\n"], mb_scrub($texto)));
    }

    /**
     * Quita el encabezado y el pie, que partirían en dos una frase que pasa de una página a otra.
     *
     * Se conservan una vez, al principio de la primera, porque pueden llevar el número de autos.
     *
     * @param  list<string>  $paginas
     * @return list<string>
     */
    private static function sinBordes(array $paginas): array
    {
        $paginas = array_map(fn (string $pagina) => explode("\n", $pagina), $paginas);
        // "Página 2" y "Página 3" son la misma línea.
        $forma = fn (string $linea) => preg_replace('/\d+/', '#', $linea);
        $veces = [];

        foreach ($paginas as $lineas) {
            foreach (array_unique(array_map($forma, self::bordes($lineas))) as $linea) {
                $veces[$linea] = ($veces[$linea] ?? 0) + 1;
            }
        }

        $repetidas = array_filter($veces, fn (int $cuantas, string $linea) => $linea !== '' && $cuantas > 1 && $cuantas > count($paginas) / 2, ARRAY_FILTER_USE_BOTH);
        $sueltas = [];

        foreach ($paginas as &$lineas) {
            foreach (self::bordes($lineas) as $i => $linea) {
                if (isset($repetidas[$forma($linea)])) {
                    $sueltas[$forma($linea)] ??= $linea;
                    unset($lineas[$i]);
                }
            }
        }

        unset($lineas);

        if ($paginas !== []) {
            array_unshift($paginas[0], ...array_values($sueltas));
        }

        return array_map(fn (array $lineas) => implode("\n", $lineas), $paginas);
    }

    /**
     * Las tres primeras líneas y las tres últimas, que es donde están el encabezado y el pie.
     *
     * @param  list<string>  $lineas
     * @return array<int, string>
     */
    private static function bordes(array $lineas): array
    {
        return array_slice($lineas, 0, 3, true) + array_slice($lineas, -3, null, true);
    }
}
