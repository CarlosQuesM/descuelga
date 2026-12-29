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

    private string $texto = '';

    private ?Paginas $paginas = null;

    private function __construct(private Expediente $expediente) {}

    public static function deDocumento(Documento $documento): self
    {
        $documento->loadMissing('expediente.cliente');

        if ($documento->expediente === null) {
            throw new LecturaImposible('Este archivo no está en ningún expediente.');
        }

        $paginas = LectorPdf::leer($documento);
        $protegido = self::de(LectorPdf::unir($paginas), $documento->expediente);
        $protegido->paginas = new Paginas($paginas);

        return $protegido;
    }

    public static function de(string $texto, Expediente $expediente): self
    {
        $protegido = new self($expediente);
        $protegido->texto = $texto;
        $protegido->taparTodo();

        return $protegido;
    }

    /**
     * Tapa lo que escribe el abogado con las mismas marcas que el documento, para que la IA sepa de quién habla.
     */
    public function taparPregunta(string $pregunta): string
    {
        $documento = $this->texto;
        $this->texto = $pregunta;

        // Primero lo que ya se ha tapado en el documento, de lo más largo a lo más corto.
        $conocidos = $this->ocultos;
        uasort($conocidos, fn (string $a, string $b) => mb_strlen($b) <=> mb_strlen($a));

        foreach ($conocidos as $clave => $dato) {
            $this->cambiar($this->patron(implode('[\s,.]+', array_map($this->sinTildes(...), $this->palabras($dato))), 'iu'), $clave);
        }

        // Y "¿ha confirmado Soto?", si en el documento está don Julián Soto.
        foreach (preg_grep('/^\[(CLIENTE|CONTRARIO|PERSONA)_/', array_keys($this->ocultos)) as $clave) {
            foreach ($this->palabras($this->ocultos[$clave]) as $palabra) {
                if (mb_strlen($palabra) >= 3) {
                    $this->cambiar($this->patronDePalabra($palabra), $clave);
                }
            }
        }

        $this->taparTodo();
        // "Reformas Brisa" es una marca, no dos seguidas.
        $this->texto = preg_replace('/(\[[A-Z]+_\d+\])(?:[\s,.]*\1)+/', '$1', $this->texto);

        [$pregunta, $this->texto] = [$this->texto, $documento];

        return $pregunta;
    }

    private function taparTodo(): void
    {
        $this->taparDireccion($this->expediente->cliente->direccion);

        foreach (self::PATRONES as $marca => $patrones) {
            foreach ((array) $patrones as $patron) {
                $this->tapar($marca, $patron);
            }
        }

        $this->taparNombre('CLIENTE', $this->expediente->cliente->nombre);
        $this->taparNombre('CONTRARIO', $this->expediente->contrario);

        $palabra = "\p{Lu}[\p{L}'’-]+";
        $this->tapar('PERSONA', '/(?<!\p{L})'.self::TRATAMIENTO."\s+\K{$palabra}(?:\s+(?:(?:de|del|la|las|los|y)\s+)*{$palabra}){0,3}/u");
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
        foreach ($this->ocultos as $clave => $dato) {
            // "Bar Tres Olmos, S. L." se tapa sin su último punto, que puede ser el de la frase. Si la IA no lo pone, se pone aquí.
            if (preg_match('/\.\s?\p{Lu}$/u', $dato)) {
                $texto = preg_replace('/'.preg_quote($clave, '/').'(?!\.)/', $clave.'.', $texto);
            }
        }

        return strtr($texto, $this->ocultos);
    }

    /**
     * En qué página está cada frase. Las frases, con los datos ya en su sitio.
     *
     * @param  list<string>  $frases
     * @return array<string, int>
     */
    public function paginas(array $frases): array
    {
        return $this->paginas?->de($frases) ?? [];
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
            if (mb_strlen($palabra) >= 3 && preg_match('/^\p{Lu}/u', $palabra)) {
                $this->tapar($marca, $this->patronDePalabra($palabra));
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
     * Una palabra suelta, solo con mayúscula: Sol es un apellido y "el sol" no.
     */
    private function patronDePalabra(string $palabra): string
    {
        return $this->patron('(?=\p{Lu})(?i:'.$this->sinTildes($palabra).')', 'u');
    }

    private function cambiar(string $patron, string $clave): void
    {
        $this->texto = preg_replace($patron, $clave, $this->texto);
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
