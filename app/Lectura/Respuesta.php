<?php

namespace App\Lectura;

/**
 * Lo que se le contesta al abogado cuando pregunta por un documento. No se guarda en la base de datos.
 */
readonly class Respuesta
{
    /**
     * @param  ?string  $texto  La respuesta, o null si no la hay o no se ha podido comprobar
     * @param  list<string>  $citas  Las frases del documento de donde sale
     * @param  array<string, int>  $paginas  En qué página está cada frase. Vacío si el documento solo tiene una
     * @param  ?string  $enviada  La pregunta que ha recibido la IA, con los datos personales tapados
     */
    public function __construct(
        public string $pregunta,
        public ?string $texto = null,
        public array $citas = [],
        public ?string $aviso = null,
        public ?string $enviada = null,
        public array $paginas = [],
    ) {}
}
