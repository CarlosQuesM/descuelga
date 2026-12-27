<?php

namespace App\Http\Controllers;

use App\Lectura\LectorConIa;
use App\Lectura\Lectura;
use App\Lectura\LecturaImposible;
use App\Models\Documento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        ]);
    }
}
