<?php

namespace App\Enums;

use ZipArchive;

/**
 * Tipos de archivo admitidos. Se reconocen por su contenido, no por el nombre:
 * un programa con el nombre cambiado a "demanda.pdf" no pasa.
 */
enum TipoArchivo: string
{
    case Pdf = 'pdf';
    case Jpg = 'jpg';
    case Png = 'png';
    case Word = 'docx';

    public static function reconocer(string $ruta): ?self
    {
        $inicio = (string) file_get_contents($ruta, length: 8);

        return match (true) {
            str_starts_with($inicio, '%PDF-') => self::Pdf,
            str_starts_with($inicio, "\xFF\xD8\xFF") => self::Jpg,
            $inicio === "\x89PNG\r\n\x1A\n" => self::Png,
            str_starts_with($inicio, "PK\x03\x04") && self::esWord($ruta) => self::Word,
            default => null,
        };
    }

    public function mime(): string
    {
        return match ($this) {
            self::Pdf => 'application/pdf',
            self::Jpg => 'image/jpeg',
            self::Png => 'image/png',
            self::Word => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        };
    }

    /**
     * Los navegadores no enseñan archivos de Word: esos se descargan.
     */
    public function seVeEnElNavegador(): bool
    {
        return $this !== self::Word;
    }

    /**
     * Un .docx es un ZIP que lleva dentro word/document.xml.
     */
    private static function esWord(string $ruta): bool
    {
        $zip = new ZipArchive;

        if ($zip->open($ruta, ZipArchive::RDONLY) !== true) {
            return false;
        }

        $esWord = $zip->locateName('word/document.xml') !== false;
        $zip->close();

        return $esWord;
    }
}
