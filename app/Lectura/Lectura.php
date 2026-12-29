<?php

namespace App\Lectura;

/**
 * Lo que se le propone al abogado después de leer un documento. Nada de esto está guardado todavía.
 */
readonly class Lectura
{
    /**
     * @param  list<array{tipo: string, texto: string, fecha: string, hora: ?string, cita: string, antes: bool}>  $fechas
     * @param  list<array{texto: string, cita: string}>  $pedir
     * @param  list<string>  $avisos
     * @param  array<string, int>  $paginas  En qué página está cada frase. Vacío si el documento solo tiene una
     * @param  ?string  $enviado  El texto que ha recibido la IA, con los datos personales tapados
     */
    public function __construct(
        public bool $conIa,
        public ?string $resumen = null,
        public array $fechas = [],
        public ?string $contar = null,
        public array $pedir = [],
        public array $avisos = [],
        public ?string $enviado = null,
        public array $paginas = [],
    ) {}
}
