<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Models\Expediente;
use App\Models\Pendiente;
use Illuminate\View\View;

class InicioController extends Controller
{
    private const DIAS_DE_AVISO = 7;

    public function __invoke(): View
    {
        return view('inicio', [
            // Primero lo que lleva más tiempo esperando.
            'sinRevisar' => Documento::sinRevisar()->with('cliente', 'subidoPor')->oldest()->oldest('id')->get(),
            // Sin límite a propósito: un plazo escondido es peor que una lista larga.
            'vencePronto' => Pendiente::whereNull('hecho_el')
                ->whereDate('fecha', '<=', today()->addDays(self::DIAS_DE_AVISO))
                ->with('expediente.cliente', 'documento')
                ->orderBy('fecha')->orderBy('hora')->orderBy('id')
                ->get(),
            'expedientes' => Expediente::with('cliente')->latest('updated_at')->latest('id')->limit(6)->get(),
        ]);
    }
}
