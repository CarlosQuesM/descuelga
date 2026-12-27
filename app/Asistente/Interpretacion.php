<?php

namespace App\Asistente;

/**
 * Lo que se ha entendido de una pregunta.
 */
readonly class Interpretacion
{
    /**
     * @param  ?string  $estado  "abiertos", "cerrados" o null si da igual
     * @param  list<string>  $palabras  Lo que hay que buscar, o el asunto del que se habla
     */
    public function __construct(
        public Consulta $consulta,
        public ?string $estado = null,
        public array $palabras = [],
    ) {}
}
