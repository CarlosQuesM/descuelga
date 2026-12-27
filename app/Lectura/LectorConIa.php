<?php

namespace App\Lectura;

use App\Models\Documento;
use Illuminate\Support\Str;

/**
 * Lee un documento con IA: tapa los datos personales, pregunta, comprueba la respuesta y devuelve los datos a su sitio.
 *
 * La IA propone y la aplicación comprueba. Lo que no se puede encontrar en el documento se descarta.
 */
class LectorConIa
{
    /** Unas cinco páginas. Más no caben en el límite por minuto del plan gratuito. */
    private const MAXIMO = 12000;

    public function __construct(private Groq $groq, private LectorSinIa $sinIa) {}

    /**
     * @throws LecturaImposible si el documento no tiene texto
     */
    public function leer(Documento $documento): Lectura
    {
        $protegido = TextoProtegido::deDocumento($documento);
        $enviado = mb_substr($protegido->texto(), 0, self::MAXIMO);

        try {
            $respuesta = $this->groq->leer($enviado);
        } catch (IaNoDisponible $error) {
            return $this->sinIa->leer($protegido->restaurar($protegido->texto()), $error->getMessage());
        }

        $original = new TextoOriginal($enviado);
        $fechas = $this->comprobarFechas($respuesta['fechas'], $original);
        $pedir = $this->comprobarCitas($respuesta['pedir'], $original);
        $resumen = $this->comprobarTexto($respuesta['resumen'], $original);
        $contar = blank($respuesta['contar']) ? null : $this->comprobarTexto($respuesta['contar'], $original);

        $descartados = count($respuesta['fechas']) - count($fechas) + count($respuesta['pedir']) - count($pedir)
            + ($resumen === null ? 1 : 0) + ($contar === null && filled($respuesta['contar']) ? 1 : 0);

        return new Lectura(
            conIa: true,
            resumen: $this->restaurar($resumen, $protegido),
            fechas: $this->restaurar($fechas, $protegido),
            contar: $this->restaurar($contar, $protegido),
            pedir: $this->restaurar($pedir, $protegido),
            avisos: array_values(array_filter([
                $descartados > 0 ? "Se ha descartado parte de la respuesta de la IA ({$descartados}): no se ha podido comprobar en el documento o la fecha ya ha pasado." : null,
                $enviado !== $protegido->texto() ? 'El documento es largo y la IA solo ha leído el principio. Revisa el resto.' : null,
            ])),
            enviado: $enviado,
        );
    }

    /**
     * El trozo copiado tiene que estar en el documento, y la fecha, en ese trozo.
     */
    private function comprobarFechas(array $fechas, TextoOriginal $original): array
    {
        $buenas = array_filter($fechas, fn (array $fecha) => $fecha['fecha'] >= today()->toDateString()
            && in_array($fecha['fecha'], Fechas::completas($fecha['cita']), true));

        return array_map(fn (array $fecha) => [
            ...$fecha,
            'hora' => in_array($fecha['hora'], Fechas::horas($fecha['cita']), true) ? $fecha['hora'] : null,
            'antes' => Fechas::diceAntesDe($fecha['cita'], $fecha['fecha']),
        ], $this->comprobarCitas($buenas, $original));
    }

    /**
     * Cambia cada trozo por la frase entera del documento y quita los que no están.
     */
    private function comprobarCitas(array $datos, TextoOriginal $original): array
    {
        $comprobados = [];

        foreach ($datos as $dato) {
            $trozo = $original->buscar($dato['cita']);

            if ($trozo !== null) {
                $comprobados[] = [...$dato, 'texto' => Str::ucfirst($dato['texto']), 'cita' => $original->fraseDe($trozo)];
            }
        }

        return $comprobados;
    }

    /**
     * El resumen no se puede comprobar palabra por palabra, pero sus fechas y sus horas sí.
     */
    private function comprobarTexto(string $texto, TextoOriginal $original): ?string
    {
        $documento = $original->completo();
        $inventado = [
            ...array_diff(Fechas::completas($texto), Fechas::completas($documento)),
            ...array_diff(Fechas::diasYMeses($texto), Fechas::diasYMeses($documento)),
            ...array_diff(Fechas::horas($texto), Fechas::horas($documento)),
        ];

        return $inventado === [] ? $texto : null;
    }

    private function restaurar(mixed $dato, TextoProtegido $protegido): mixed
    {
        return match (true) {
            is_array($dato) => array_map(fn ($parte) => $this->restaurar($parte, $protegido), $dato),
            is_string($dato) => preg_replace('/\s+/u', ' ', $protegido->restaurar($dato)),
            default => $dato,
        };
    }
}
