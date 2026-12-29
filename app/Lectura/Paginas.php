<?php

namespace App\Lectura;

/**
 * Sabe en qué página del PDF está una frase.
 *
 * La busca la aplicación. A la IA no se le pregunta, porque podría decir una página que no es.
 */
class Paginas
{
    /** @var list<string> Las palabras de todo el documento, seguidas. */
    private array $palabras = [];

    /** @var list<int> En qué página está cada una de esas palabras. */
    private array $pagina = [];

    /**
     * @param  list<string>  $textos  El texto de cada página, en orden
     */
    public function __construct(private array $textos)
    {
        foreach ($textos as $i => $texto) {
            foreach (TextoOriginal::enPalabras($texto) as $palabra) {
                $this->palabras[] = $palabra;
                $this->pagina[] = $i + 1;
            }
        }
    }

    /**
     * Cada frase con su página. Si pasa de una página a otra, es la página donde empieza.
     *
     * @param  list<string>  $frases
     * @return array<string, int>
     */
    public function de(array $frases): array
    {
        // Si solo hay una página, decirlo no ayuda a encontrar nada.
        if (count($this->textos) < 2) {
            return [];
        }

        $halladas = [];

        foreach ($frases as $frase) {
            $posicion = TextoOriginal::posicion(TextoOriginal::enPalabras($frase), $this->palabras);

            if ($posicion !== null) {
                $halladas[$frase] = $this->pagina[$posicion];
            }
        }

        return $halladas;
    }
}
