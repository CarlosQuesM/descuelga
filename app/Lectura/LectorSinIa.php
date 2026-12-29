<?php

namespace App\Lectura;

use App\Enums\TipoPendiente;

/**
 * La reserva cuando la IA no está: busca las fechas con reglas fijas. No resume ni redacta nada.
 */
class LectorSinIa
{
    public function leer(TextoProtegido $protegido, string $motivo): Lectura
    {
        $texto = $protegido->restaurar($protegido->texto());
        $fechas = [];

        foreach ((new TextoOriginal($texto))->frases() as $frase) {
            $horas = Fechas::horas($frase);
            $esVista = preg_match('/juicio|vista|audiencia|comparecencia|conciliaci/iu', $frase) === 1;

            foreach (Fechas::completas($frase) as $fecha) {
                if ($fecha >= today()->toDateString()) {
                    $fechas[] = [
                        'tipo' => ($esVista ? TipoPendiente::Vista : TipoPendiente::Plazo)->value,
                        'texto' => $esVista ? 'Vista o juicio' : 'Fecha límite',
                        'fecha' => $fecha,
                        'hora' => count($horas) === 1 ? $horas[0] : null,
                        'cita' => $frase,
                        'antes' => Fechas::diceAntesDe($frase, $fecha),
                    ];
                }
            }
        }

        return new Lectura(
            conIa: false,
            fechas: $fechas,
            avisos: ["Lectura sin IA: {$motivo} Solo se han buscado las fechas, con reglas fijas. Revísalas con el documento delante."],
            paginas: $protegido->paginas(array_column($fechas, 'cita')),
        );
    }
}
