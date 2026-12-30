<?php

namespace App\Http\Controllers;

use App\Enums\EstadoExpediente;
use App\Enums\TipoAnotacion;
use App\Enums\TipoPendiente;
use App\Http\Requests\LlamadaRequest;
use App\Models\Anotacion;
use App\Models\Cliente;
use App\Models\Expediente;
use App\Models\Pendiente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LlamadaController extends Controller
{
    public function descolgar(Cliente $cliente): View|RedirectResponse
    {
        $expedientes = $cliente->expedientes()
            ->with([
                'documentos' => fn ($consulta) => $consulta->latest('id'),
                'pendientes' => fn ($consulta) => $consulta->whereNull('hecho_el')->whereIn('tipo', [TipoPendiente::Pedir, TipoPendiente::Vista, TipoPendiente::Promesa]),
                // Solo la última de cada expediente.
                'anotaciones' => fn ($consulta) => $consulta->where('tipo', TipoAnotacion::Llamada)->limit(1),
            ])
            ->latest('id')
            ->get()
            // Los cerrados, al final: casi nadie llama por ellos.
            ->sortBy(fn (Expediente $expediente) => $expediente->estado === EstadoExpediente::Cerrado)
            ->values();

        if ($expedientes->isEmpty()) {
            return redirect()->route('clientes.show', $cliente)
                ->with('aviso', 'Para apuntar una llamada, abre antes un expediente.');
        }

        return view('llamada', ['cliente' => $cliente, 'expedientes' => $expedientes]);
    }

    public function colgar(LlamadaRequest $request, Cliente $cliente): RedirectResponse
    {
        $expediente = $cliente->expedientes()->findOrFail($request->validated('expediente_id'));

        // La nota y la promesa se guardan juntas: o entran las dos o ninguna.
        DB::transaction(function () use ($request, $expediente) {
            $nota = new Anotacion([
                'tipo' => TipoAnotacion::Llamada,
                'texto' => $request->validated('texto') ?? 'Llamada sin nota.',
                'fecha' => now(),
                'duracion' => $request->validated('duracion'),
            ]);
            $nota->expediente()->associate($expediente);
            $nota->autor()->associate($request->user());
            $nota->save();

            if ($request->validated('promesa') === null) {
                return;
            }

            $promesa = new Pendiente([
                'tipo' => TipoPendiente::Promesa,
                'texto' => $request->validated('promesa'),
                'fecha' => $request->validated('fecha'),
            ]);
            $promesa->expediente()->associate($expediente);
            $promesa->autor()->associate($request->user());
            $promesa->save();
        });

        return redirect()->route('expedientes.show', $expediente)
            ->with('aviso', 'Llamada guardada en el historial.')
            ->with('trasLlamada', true);
    }
}
