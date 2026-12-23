<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Lo que se ha escrito en el buscador. Si llega algo que no es un texto, se ignora.
     */
    protected function textoBuscado(Request $request): string
    {
        $texto = $request->query('q');

        return is_string($texto) ? trim($texto) : '';
    }
}
