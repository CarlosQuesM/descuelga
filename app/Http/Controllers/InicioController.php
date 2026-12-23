<?php

namespace App\Http\Controllers;

use App\Models\Expediente;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(): View
    {
        return view('inicio', [
            'expedientes' => Expediente::with('cliente')->latest('updated_at')->latest('id')->limit(6)->get(),
        ]);
    }
}
