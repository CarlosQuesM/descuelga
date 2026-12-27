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
    public static function leer(Documento $documento): string
    {
        if ($documento->tipo !== TipoArchivo::Pdf) {
            throw new LecturaImposible('De momento solo se puede leer el texto de los archivos PDF.');
        }

        return self::texto($documento->contenido());
    }

    public static function texto(string $pdf): string
    {
        $config = new Config;
        $config->setRetainImageContent(false); // Las imágenes no hacen falta y ocupan mucha memoria.

        try {
            $paginas = array_map(fn (Page $pagina) => $pagina->getText(), (new Parser([], $config))->parseContent($pdf)->getPages());
        } catch (Throwable $error) {
            throw new LecturaImposible('No se ha podido sacar el texto de este PDF. Puede estar dañado o protegido.', previous: $error);
        }

        $texto = self::unir(array_map(self::limpiar(...), $paginas));

        if (preg_match_all('/\p{L}/u', $texto) < 20) {
            throw new LecturaImposible('Este PDF no tiene texto. Seguramente es una foto o un escaneo.');
        }

        return $texto;
    }

    /**
     * Quita espacios repetidos y caracteres raros. Los saltos de línea se quedan.
     */
    private static function limpiar(string $texto): string
    {
        return trim(preg_replace(['/[^\S\n]+/u', '/ ?\n ?/'], [' ', "\n"], mb_scrub($texto)));
    }

    /**
     * Une las páginas sin el encabezado ni el pie, que partirían en dos una frase que pasa de una página a otra.
     *
     * Se conservan una vez, al principio, porque pueden llevar el número de autos.
     *
     * @param  list<string>  $paginas
     */
    private static function unir(array $paginas): string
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

        return trim(implode("\n", [...$sueltas, ...array_merge([], ...array_map(array_values(...), $paginas))]));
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
