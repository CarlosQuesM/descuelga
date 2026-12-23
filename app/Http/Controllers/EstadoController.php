<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Comprueba la base de datos y cuánto tarda en responder.
 * Sirve para medir el arranque en Vercel. Para mantener despierta
 * la aplicación se usa /up, que no toca la base de datos.
 */
class EstadoController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $inicio = hrtime(true);

        try {
            DB::select('select 1');
        } catch (Throwable $error) {
            report($error); // El detalle va al registro, nunca a la respuesta.

            return response()->json(['base_de_datos' => false], 503);
        }

        return response()->json([
            'base_de_datos' => true,
            'ms_base_de_datos' => round((hrtime(true) - $inicio) / 1e6, 1),
        ]);
    }
}
