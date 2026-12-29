<?php

namespace App\Http\Controllers;

use App\Lectura\LecturaImposible;
use App\Lectura\PreguntasConIa;
use App\Lectura\Respuesta;
use App\Models\Documento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PreguntaController extends Controller
{
    /** Las que se ven a la vez en la pantalla. */
    private const MAXIMO = 10;

    public function __invoke(Request $request, Documento $documento, PreguntasConIa $ia): View|RedirectResponse
    {
        // En su propia bolsa de errores: los del formulario de al lado son otra cosa.
        $datos = $request->validateWithBag('pregunta',
            ['pregunta' => ['required', 'string', 'max:300']],
            ['pregunta.required' => 'Escribe una pregunta.', 'pregunta.max' => 'La pregunta es demasiado larga.'],
        );

        try {
            $respuesta = $ia->responder($documento, $datos['pregunta']);
        } catch (LecturaImposible $error) {
            $respuesta = new Respuesta($datos['pregunta'], aviso: $error->getMessage());
        }

        $anteriores = $request->session()->get("preguntas.{$documento->id}", []);
        $request->session()->put("preguntas.{$documento->id}", array_slice([get_object_vars($respuesta), ...$anteriores], 0, self::MAXIMO));

        // Con JavaScript solo se cambia la lista: así no se pierde lo que el abogado estaba corrigiendo.
        return $request->ajax()
            ? view('documentos.respuestas', ['documento' => $documento, 'respuestas' => self::respuestas($request, $documento)])
            : redirect()->route('documentos.lectura', $documento);
    }

    /**
     * @return list<Respuesta> La última pregunta, primero.
     */
    public static function respuestas(Request $request, Documento $documento): array
    {
        return array_map(fn (array $datos) => new Respuesta(...$datos), $request->session()->get("preguntas.{$documento->id}", []));
    }
}
