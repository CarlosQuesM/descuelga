<?php

namespace App\Lectura;

use App\Enums\TipoArchivo;
use App\Models\Documento;
use Smalot\PdfParser\Config;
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
            $texto = (new Parser([], $config))->parseContent($pdf)->getText();
        } catch (Throwable $error) {
            throw new LecturaImposible('No se ha podido sacar el texto de este PDF. Puede estar dañado o protegido.', previous: $error);
        }

        // Espacios repetidos y caracteres raros fuera; los saltos de línea se quedan.
        $texto = trim(preg_replace(['/[^\S\n]+/u', '/ ?\n ?/'], [' ', "\n"], mb_scrub($texto)));

        if (preg_match_all('/\p{L}/u', $texto) < 20) {
            throw new LecturaImposible('Este PDF no tiene texto. Seguramente es una foto o un escaneo.');
        }

        return $texto;
    }
}
