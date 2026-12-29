<?php

namespace App\Lectura;

use App\Models\Documento;

/**
 * Contesta a una pregunta sobre un documento. Sin una frase del documento que la respalde, no hay respuesta.
 */
class PreguntasConIa
{
    public function __construct(private Groq $groq) {}

    /**
     * @throws LecturaImposible si el documento no tiene texto
     */
    public function responder(Documento $documento, string $pregunta): Respuesta
    {
        $protegido = TextoProtegido::deDocumento($documento);
        $leido = mb_substr($protegido->texto(), 0, LectorConIa::MAXIMO);
        $enviada = $protegido->taparPregunta($pregunta);

        try {
            $respuesta = $this->groq->preguntar($leido, $enviada);
        } catch (IaNoDisponible $error) {
            return new Respuesta($pregunta, aviso: 'Ahora no se puede preguntar: '.$error->getMessage());
        }

        $original = new TextoOriginal($leido);
        $citas = $this->comprobarCitas($respuesta['citas'], $original);
        $texto = $respuesta['respuesta'];

        [$texto, $citas, $aviso] = match (true) {
            blank($texto) => [null, [], $leido === $protegido->texto()
                ? 'No lo he encontrado en el documento.'
                : 'No lo he encontrado. El documento es largo y la IA solo ha leído el principio.'],
            $citas === [] => [null, [], 'La IA ha contestado, pero no se ha podido comprobar en el documento. Respuesta descartada.'],
            // Las frases son buenas aunque la explicación no lo sea: se enseñan solas.
            ! $original->respaldaFechas($texto) || ! $original->respaldaCifras($texto) => [null, $citas, 'Esto es lo que pone en el documento:'],
            default => [$texto, $citas, null],
        };

        $citas = array_map($protegido->restaurar(...), $citas);

        return new Respuesta(
            pregunta: $pregunta,
            texto: $texto === null ? null : $protegido->restaurar($texto),
            citas: $citas,
            aviso: $aviso,
            enviada: $enviada,
            paginas: $protegido->paginas($citas),
        );
    }

    /**
     * @param  list<string>  $citas
     * @return list<string>
     */
    private function comprobarCitas(array $citas, TextoOriginal $original): array
    {
        $halladas = array_filter(array_map($original->buscar(...), $citas));

        return array_values(array_unique(array_map($original->fraseDe(...), $halladas)));
    }
}
