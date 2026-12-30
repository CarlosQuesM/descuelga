<?php

namespace App\Http\Controllers;

use App\Enums\EstadoExpediente;
use App\Enums\TipoPendiente;
use App\Http\Requests\ExpedienteRequest;
use App\Models\Cliente;
use App\Models\Expediente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpedienteController extends Controller
{
    public function index(Request $request): View
    {
        $q = $this->textoBuscado($request);
        $estado = is_string($request->query('estado')) ? EstadoExpediente::tryFrom($request->query('estado')) : null;

        return view('expedientes.index', [
            'q' => $q,
            'estado' => $estado,
            'expedientes' => Expediente::buscar($q)
                ->when($estado, fn ($consulta) => $consulta->where('estado', $estado))
                ->with('cliente')
                ->latest('id')
                ->simplePaginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(Cliente $cliente): View
    {
        return view('expedientes.formulario', [
            'cliente' => $cliente,
            'expediente' => new Expediente(['estado' => EstadoExpediente::Preparacion]),
        ]);
    }

    public function store(ExpedienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $expediente = new Expediente($request->validated());
        $expediente->cliente()->associate($cliente);
        $expediente->responsable()->associate($request->user());
        $expediente->abrir();

        return redirect()->route('expedientes.show', $expediente)
            ->with('aviso', "Expediente {$expediente->numero} abierto.");
    }

    public function show(Request $request, Expediente $expediente): View
    {
        $pendientes = $expediente->pendientes()->with('documento')->get();
        $sinHacer = $pendientes->whereNull('hecho_el');

        return view('expedientes.show', [
            'ver' => in_array($request->query('ver'), ['archivos', 'historial'], true) ? $request->query('ver') : 'resumen',
            'sinRevisar' => $expediente->documentos()->sinRevisar()->with('subidoPor')->latest('id')->get(),
            'expediente' => $expediente->load('cliente', 'responsable', 'enlace'),
            'documentos' => $expediente->documentos()->latest('id')->get(),
            'anotaciones' => $expediente->anotaciones()->with('autor')->get(),
            'vencePronto' => $sinHacer->where('tipo', '!=', TipoPendiente::Pedir),
            'porPedir' => $sinHacer->where('tipo', TipoPendiente::Pedir),
            'hechos' => $pendientes->whereNotNull('hecho_el')->sortByDesc('hecho_el'),
        ]);
    }

    public function edit(Expediente $expediente): View
    {
        return view('expedientes.formulario', [
            'cliente' => $expediente->cliente,
            'expediente' => $expediente,
        ]);
    }

    public function update(ExpedienteRequest $request, Expediente $expediente): RedirectResponse
    {
        $expediente->actualizarPor($request->user(), $request->validated());

        return redirect()->route('expedientes.show', $expediente)->with('aviso', 'Cambios guardados.');
    }
}
