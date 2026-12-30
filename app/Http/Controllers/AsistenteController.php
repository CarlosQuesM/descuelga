<?php

namespace App\Http\Controllers;

use App\Asistente\Asistente;
use App\Asistente\Contestacion;
use App\Asistente\Encargos;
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
                : $this->asistente->contestar($escrito, $charla['cliente'] ? Cliente::find($charla['cliente']) : null, $charla['espera'], isset($charla['expediente']) ? Expediente::find($charla['expediente']) : null, $charla['duda'] ?? null);

            $this->apuntar($request, $elegido->nombre ?? $escrito, $respuesta);
        }

        return $this->seguir($request);
    }

    /**
     * Guarda o descarta el cambio que se había preparado. Lo que se guarda sale de la sesión, no del formulario.
     */
    public function confirmar(Request $request, Encargos $encargos): View|RedirectResponse
    {
        $datos = $request->validateWithBag('asistente', [
            'clave' => ['required', 'string', 'max:40'],
            'decision' => ['required', 'in:si,no'],
        ]);

        // Se quita al leerla: un segundo clic no lo guarda dos veces.
        $propuesta = $request->session()->pull('charla.propuesta');

        $respuesta = match (true) {
            // La clave evita confirmar otra cosa desde una pestaña que se quedó atrás.
            $propuesta === null || ! hash_equals($propuesta['clave'], $datos['clave']) => new Contestacion('Eso ya no se puede confirmar. Pídemelo otra vez.'),
            $datos['decision'] === 'no' => new Contestacion('De acuerdo. No he guardado nada.'),
            $propuesta['boton'] === null => new Contestacion('Antes hay que corregir los datos. No he guardado nada.'),
            default => $encargos->cumplir($propuesta, $request->user()),
        };

        $this->apuntar($request, $datos['decision'] === 'no' ? 'Cancelar' : ($propuesta['boton'] ?? 'Confirmar'), $respuesta);

        return $this->seguir($request);
    }

    public function destroy(Request $request): View|RedirectResponse
    {
        $request->session()->forget('charla');

        return $request->ajax() ? $this->conversacion($request) : redirect()->route('asistente.show');
    }

    private function apuntar(Request $request, string $escrito, Contestacion $respuesta): void
    {
        $charla = $request->session()->get('charla', []);

        $request->session()->put('charla', [
            'cliente' => $respuesta->cliente ?? $charla['cliente'] ?? null,
            'expediente' => $respuesta->expediente,
            'espera' => $respuesta->espera,
            'duda' => $respuesta->duda,
            // Con cualquier mensaje nuevo, lo que estaba sin confirmar deja de valer.
            'propuesta' => $respuesta->propuesta,
            'mensajes' => array_slice([...$charla['mensajes'] ?? [], ['escrito' => $escrito, 'respuesta' => get_object_vars($respuesta)]], -self::MAXIMO),
        ]);
    }

    /**
     * Sin JavaScript se recarga la página: se vuelve a lo último que se ha preguntado, no al principio.
     */
    private function seguir(Request $request): View|RedirectResponse
    {
        return $request->ajax() ? $this->conversacion($request) : redirect(route('asistente.show').'#ultimo');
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
