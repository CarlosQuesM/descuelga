<?php

namespace App\Http\Controllers;

use App\Http\Requests\PendienteRequest;
use App\Models\Expediente;
use App\Models\Pendiente;
use Illuminate\Http\RedirectResponse;

class PendienteController extends Controller
{
    public function store(PendienteRequest $request, Expediente $expediente): RedirectResponse
    {
        $pendiente = new Pendiente($request->safe()->only('tipo', 'fecha', 'hora'));
        $pendiente->texto = $request->validated('pendiente');
        $pendiente->expediente()->associate($expediente);
        $pendiente->autor()->associate($request->user());
        $pendiente->save();

        return redirect()->route('expedientes.show', $expediente)->with('aviso', 'Pendiente guardado.');
    }

    public function hecho(Pendiente $pendiente): RedirectResponse
    {
        // Si ya estaba hecho, se conserva la primera fecha.
        $pendiente->hecho_el ??= now();
        $pendiente->save();

        return back()->with('aviso', "Hecho: {$pendiente->texto}");
    }

    public function reabrir(Pendiente $pendiente): RedirectResponse
    {
        $pendiente->hecho_el = null;
        $pendiente->save();

        return back()->with('aviso', "Vuelve a estar pendiente: {$pendiente->texto}");
    }
}
