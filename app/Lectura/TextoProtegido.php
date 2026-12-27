<?php

namespace App\Lectura;

use App\Models\Documento;
use App\Models\Expediente;

/**
 * Un texto sin datos personales, listo para enviarlo a la IA.
 *
 * "Marta Rueda" pasa a ser "[CLIENTE_1]". La lista de qué es cada marca no sale de la aplicación,
 * y con ella se devuelven los datos a su sitio al enseñar la respuesta.
 */
class TextoProtegido
{
    /** Tapa también los nombres que no están en la ficha, si llevan delante "don", "doña", "Sr."... */
    private const TRATAMIENTO = '(?:D\.ª?|Dª\.?|Dña\.?|(?i:don|doña|sr\.|sra\.|srta\.))';

    private const PATRONES = [
        'CORREO' => '/[\w.+-]+@[\w-]+(?:\.[\w-]+)+/u',
        'CUENTA' => '/\bES\d{2}(?:[\s-]?\d{4}){5}\b/i',
        'NIF' => [
            '/(?<![\p{L}\d])\d{1,2}[.\s]?\d{3}[.\s]?\d{3}(?:[\s-]?[A-Z]|[a-z])(?![\p{L}\d])/u',
            '/(?<![\p{L}\d])[A-HJNP-SU-Z][\s-]?\d{7}[\s-]?[\dA-Z](?![\p{L}\d])/u',
        ],
        // Solo como se escriben los teléfonos, para no confundirlos con una fecha.
        'TELEFONO' => '/(?<!\d)(?:(?:\+|00)34[\s.-]?)?(?:[6-9]\d{2}([\s.-]?)\d{3}\1\d{3}|[6-9]\d{2}([\s.-])\d{2}\2\d{2}\2\d{2}|[6-9]\d([\s.-])\d{3}\3\d{2}\3\d{2})(?!\d)/',
    ];

    /** @var array<string, string> Cada marca con el dato que esconde. */
    private array $ocultos = [];

    private function __construct(private string $texto) {}

    public static function deDocumento(Documento $documento): self
    {
        $documento->loadMissing('expediente.cliente');

        if ($documento->expediente === null) {
            throw new LecturaImposible('Este archivo no está en ningún expediente.');
        }

        return self::de(LectorPdf::leer($documento), $documento->expediente);
    }

    public static function de(string $texto, Expediente $expediente): self
    {
        $protegido = new self($texto);
        $cliente = $expediente->cliente;

        $protegido->taparDireccion($cliente->direccion);

        foreach (self::PATRONES as $marca => $patrones) {
            foreach ((array) $patrones as $patron) {
                $protegido->tapar($marca, $patron);
            }
        }

        $protegido->taparNombre('CLIENTE', $cliente->nombre);
        $protegido->taparNombre('CONTRARIO', $expediente->contrario);

        $palabra = "\p{Lu}[\p{L}'’-]+";
        $protegido->tapar('PERSONA', '/(?<!\p{L})'.self::TRATAMIENTO."\s+\K{$palabra}(?:\s+(?:(?:de|del|la|las|los|y)\s+)*{$palabra}){0,3}/u");

        return $protegido;
    }

    /**
     * El texto que se puede enviar.
     */
    public function texto(): string
    {
        return $this->texto;
    }

    /**
     * Devuelve los datos a su sitio en una respuesta de la IA.
     */
    public function restaurar(string $texto): string
    {
        return strtr($texto, $this->ocultos);
    }

    private function taparNombre(string $marca, ?string $nombre): void
    {
        $palabras = $this->palabras($nombre);

        if ($palabras === []) {
            return;
        }

        // Primero el nombre entero y después cada palabra suelta: "Marta Rueda" y "la Sra. Rueda".
        $this->tapar($marca, $this->patron(implode('[\s,.]+', array_map($this->sinTildes(...), $palabras)), 'iu'));

        foreach ($palabras as $palabra) {
            // Suelta, solo con mayúscula: Sol es un apellido y "el sol" no.
            if (mb_strlen($palabra) >= 3 && preg_match('/^\p{Lu}/u', $palabra)) {
                $this->tapar($marca, $this->patron('(?=\p{Lu})(?i:'.$this->sinTildes($palabra).')', 'u'));
            }
        }
    }

    private function taparDireccion(?string $direccion): void
    {
        if (count($palabras = $this->palabras($direccion)) >= 2) {
            $this->tapar('DIRECCION', $this->patron(implode('[\s,.]+', array_map($this->sinTildes(...), $palabras)), 'iu'));
        }
    }

    /** @return list<string> */
    private function palabras(?string $texto): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', (string) $texto, flags: PREG_SPLIT_NO_EMPTY);
    }

    /**
     * Palabras enteras, y nunca dentro de una marca ya puesta.
     */
    private function patron(string $contenido, string $opciones): string
    {
        return '/(?<![\p{L}\p{N}\[])'.$contenido.'(?![\p{L}\p{N}_])/'.$opciones;
    }

    /**
     * Para que "Martín" encuentre también "MARTIN".
     */
    private function sinTildes(string $palabra): string
    {
        return preg_replace(
            ['/[aáàä]/iu', '/[eéèë]/iu', '/[iíìï]/iu', '/[oóòö]/iu', '/[uúùü]/iu'],
            ['[aáàä]', '[eéèë]', '[iíìï]', '[oóòö]', '[uúùü]'],
            $palabra,
        );
    }

    private function tapar(string $marca, string $patron): void
    {
        $this->texto = preg_replace_callback($patron, function (array $hallado) use ($marca) {
            $clave = array_search($hallado[0], $this->ocultos, true);

            if ($clave === false) {
                $clave = "[{$marca}_".(count(preg_grep("/^\[{$marca}_/", array_keys($this->ocultos))) + 1).']';
                $this->ocultos[$clave] = $hallado[0];
            }

            return $clave;
        }, $this->texto);
    }
}
