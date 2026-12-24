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
}
