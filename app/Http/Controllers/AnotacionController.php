<?php

namespace App\Http\Controllers;

use App\Enums\TipoAnotacion;
use App\Http\Requests\AnotacionRequest;
use App\Models\Anotacion;
use App\Models\Expediente;
use Illuminate\Http\RedirectResponse;

class AnotacionController extends Controller
{
    public function store(AnotacionRequest $request, Expediente $expediente): RedirectResponse
    {
        $anotacion = new Anotacion($request->validated());
        $anotacion->tipo = TipoAnotacion::Nota;
        $anotacion->fecha = now();
        $anotacion->expediente()->associate($expediente);
        $anotacion->autor()->associate($request->user());
        $anotacion->save();

        return redirect()->route('expedientes.show', [$expediente, 'ver' => 'historial'])->with('aviso', 'Nota guardada.');
    }
}
