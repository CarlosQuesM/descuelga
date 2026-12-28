<?php

namespace App\Http\Controllers;

use App\Asistente\Asistente;
use App\Asistente\Contestacion;
use App\Models\Cliente;
use App\Models\Expediente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * La conversación vive en la sesión: se borra al salir y nadie más la ve.
 */
class AsistenteController extends Controller
{
    private const MAXIMO = 20;

    public function __construct(private Asistente $asistente) {}

    public function show(Request $request): View
    {
        return $this->conversacion($request);
    }

    public function store(Request $request): View|RedirectResponse
    {
        $datos = $request->validateWithBag('asistente', [
            'mensaje' => ['nullable', 'string', 'max:300'],
            'opcion' => ['nullable', 'string', 'max:300'],
            'cliente' => ['nullable', 'integer', 'min:1', 'max:999999999'],
        ]);

        $charla = $request->session()->get('charla', ['cliente' => null, 'espera' => null, 'mensajes' => []]);
        $escrito = trim($datos['opcion'] ?? $datos['mensaje'] ?? '');
        $elegido = isset($datos['cliente']) ? Cliente::find($datos['cliente']) : null;

        if ($elegido !== null || $escrito !== '') {
            $respuesta = $elegido !== null
                ? $this->asistente->elegir($elegido, $charla['espera'])
                : $this->asistente->contestar($escrito, $charla['cliente'] ? Cliente::find($charla['cliente']) : null, $charla['espera'], isset($charla['expediente']) ? Expediente::find($charla['expediente']) : null);

            $charla['mensajes'][] = ['escrito' => $elegido->nombre ?? $escrito, 'respuesta' => get_object_vars($respuesta)];

            $request->session()->put('charla', [
                'cliente' => $respuesta->cliente ?? $charla['cliente'],
                'expediente' => $respuesta->expediente,
                'espera' => $respuesta->espera,
                'mensajes' => array_slice($charla['mensajes'], -self::MAXIMO),
            ]);
        }

        return $request->ajax() ? $this->conversacion($request) : redirect()->route('asistente.show');
    }

    public function destroy(Request $request): View|RedirectResponse
    {
        $request->session()->forget('charla');

        return $request->ajax() ? $this->conversacion($request) : redirect()->route('asistente.show');
    }

    private function conversacion(Request $request): View
    {
        return view($request->ajax() ? 'asistente.mensajes' : 'asistente.pagina', [
            'saludo' => $this->asistente->saludar(),
            'mensajes' => array_map(
                fn (array $mensaje) => [...$mensaje, 'respuesta' => new Contestacion(...$mensaje['respuesta'])],
                $request->session()->get('charla.mensajes', []),
            ),
        ]);
    }
}
