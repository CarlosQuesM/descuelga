<?php

namespace App\Http\Controllers;

use App\Http\Requests\PendienteRequest;
use App\Models\Expediente;
use App\Models\Pendiente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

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

    public function edit(Pendiente $pendiente): View
    {
        return view('pendientes.editar', ['pendiente' => $pendiente->load('expediente')]);
    }

    public function update(PendienteRequest $request, Pendiente $pendiente): RedirectResponse
    {
        $pendiente->update(['texto' => $request->validated('pendiente'), 'fecha' => null, 'hora' => null, ...$request->safe()->only('tipo', 'fecha', 'hora')]);

        return redirect()->route('expedientes.show', $pendiente->expediente_id)->with('aviso', 'Cambios guardados.');
    }

    /**
     * Para lo apuntado por error. Podía ser un plazo, así que en el historial queda quién lo ha quitado.
     */
    public function destroy(Request $request, Pendiente $pendiente): RedirectResponse
    {
        DB::transaction(function () use ($request, $pendiente) {
            $fecha = $pendiente->fecha ? ', para el '.$pendiente->fecha->translatedFormat('j M Y') : '';
            $pendiente->expediente->apuntarNota($request->user(), "Pendiente eliminado: «{$pendiente->texto}»{$fecha}");
            $pendiente->delete();
        });

        return redirect()->route('expedientes.show', $pendiente->expediente_id)->with('aviso', 'Pendiente eliminado. Queda apuntado en el historial.');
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
