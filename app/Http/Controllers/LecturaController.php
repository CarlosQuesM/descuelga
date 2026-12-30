<?php

namespace App\Http\Controllers;

use App\Enums\EstadoExpediente;
use App\Enums\TipoPendiente;
use App\Http\Requests\ConfirmarLecturaRequest;
use App\Lectura\LectorConIa;
use App\Lectura\Lectura;
use App\Lectura\LecturaImposible;
use App\Models\Documento;
use App\Models\Pendiente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LecturaController extends Controller
{
    /**
     * Lee el documento y deja la propuesta en la sesión, no en la base de datos: todavía no la ha confirmado nadie.
     */
    public function store(Request $request, Documento $documento, LectorConIa $lector): RedirectResponse
    {
        try {
            $lectura = $lector->leer($documento);
        } catch (LecturaImposible $error) {
            return back()->with('problema', $error->getMessage());
        }

        $request->session()->put("lecturas.{$documento->id}", get_object_vars($lectura));

        // En otra página, para que al recargar no se vuelva a preguntar a la IA.
        return redirect()->route('documentos.lectura', $documento);
    }

    public function show(Request $request, Documento $documento): View|RedirectResponse
    {
        $propuesta = $request->session()->get("lecturas.{$documento->id}");

        if ($propuesta === null) {
            return $documento->expediente === null
                ? redirect()->route('documentos.index')
                : redirect()->route('expedientes.show', $documento->expediente);
        }

        return view('documentos.lectura', [
            'documento' => $documento->load('expediente.cliente'),
            'lectura' => new Lectura(...$propuesta),
            'respuestas' => PreguntaController::respuestas($request, $documento),
            'apuntados' => Pendiente::whereBelongsTo($documento)->get(),
        ]);
    }

    /**
     * Guarda lo que el abogado ha marcado y corregido. Aquí es donde la propuesta pasa a la base de datos.
     */
    public function confirmar(ConfirmarLecturaRequest $request, Documento $documento): RedirectResponse
    {
        $expediente = $documento->expediente()->firstOrFail();
        $propuesta = $request->session()->get("lecturas.{$documento->id}");
        $ficha = redirect()->route('expedientes.show', $expediente);

        if ($propuesta === null) {
            return $ficha->with('problema', 'Esa lectura ya se guardó o ha caducado. Vuelve a leer el documento.');
        }

        // Todo o nada: que no quede el juicio apuntado y el texto para el cliente sin cambiar.
        DB::transaction(function () use ($request, $documento, $expediente, $propuesta) {
            $hayVista = false;

            foreach ($request->marcadas('fechas') as $i => $dato) {
                $tipo = TipoPendiente::from($propuesta['fechas'][$i]['tipo']);
                $hayVista = $hayVista || $tipo === TipoPendiente::Vista;
                $this->apuntar($request, $documento, $tipo, $propuesta['fechas'][$i]['cita'], $dato);
            }

            foreach ($request->marcadas('pedir') as $i => $dato) {
                $this->apuntar($request, $documento, TipoPendiente::Pedir, $propuesta['pedir'][$i]['cita'], ['texto' => $dato['texto']]);
            }

            $documento->marcarRevisado();

            // Solo hacia delante: un asunto resuelto no vuelve atrás por leer un papel antiguo.
            if ($hayVista && $request->boolean('cambiar_estado') && $expediente->estado->posicion() < EstadoExpediente::Senalado->posicion()) {
                $expediente->actualizarPor($request->user(), ['estado' => EstadoExpediente::Senalado]);
            }

            if ($request->boolean('cambiar_punto')) {
                $expediente->update(['punto' => $request->validated('contar')]);
            }
        });

        $request->session()->forget(["lecturas.{$documento->id}", "preguntas.{$documento->id}"]);

        return $ficha->with('aviso', 'Guardado. Ya lo verás aquí y en la pantalla de llamada.');
    }

    /**
     * El abogado puede corregir el texto, la fecha y la hora. El tipo, la frase y el documento los pone el servidor.
     */
    private function apuntar(Request $request, Documento $documento, TipoPendiente $tipo, string $cita, array $dato): void
    {
        $pendiente = new Pendiente(['tipo' => $tipo, 'texto' => $dato['texto'], 'fecha' => $dato['fecha'] ?? null, 'hora' => $dato['hora'] ?? null]);
        $pendiente->cita = $cita;
        $pendiente->documento()->associate($documento);
        $pendiente->expediente()->associate($documento->expediente);
        $pendiente->autor()->associate($request->user());
        $pendiente->save();
    }
}
