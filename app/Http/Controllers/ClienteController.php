<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClienteRequest;
use App\Models\Cliente;
use App\Support\Texto;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View|string
    {
        $q = $this->textoBuscado($request);

        return view('clientes.index', [
            'q' => $q,
            'clientes' => Cliente::buscar($q)
                ->withCount('expedientes')
                // Primero los que empiezan por lo escrito: con «ana», Ana antes que Adriana.
                ->orderByRaw('case when busqueda like ? then 0 else 1 end', [Texto::normalizar($q).'%'])
                ->orderBy('busqueda')
                ->simplePaginate(20)
                ->withQueryString(),
        ])->fragmentIf($request->ajax(), 'resultados'); // Al buscar mientras se escribe, solo la lista.
    }

    public function create(Request $request): View
    {
        // Desde «Corregir», en el asistente. Los datos vienen de la sesión para que no salgan en la dirección.
        $dictado = $request->boolean('dictado') ? $request->session()->get('charla.propuesta.datos', []) : [];

        return view('clientes.formulario', ['cliente' => new Cliente($dictado)]);
    }

    public function store(ClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::create($request->validated());

        // Si venía del asistente, ya está hecho: que no se pueda confirmar otra vez allí.
        $request->session()->forget('charla.propuesta');

        return redirect()->route('clientes.show', $cliente)->with('aviso', 'Cliente guardado.');
    }

    public function show(Cliente $cliente): View
    {
        return view('clientes.show', [
            'cliente' => $cliente,
            'expedientes' => $cliente->expedientes()->latest('id')->get(),
            'documentos' => $cliente->documentos()->with('expediente')->latest('id')->get(),
        ]);
    }

    public function edit(Cliente $cliente): View
    {
        return view('clientes.formulario', ['cliente' => $cliente]);
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return redirect()->route('clientes.show', $cliente)->with('aviso', 'Cambios guardados.');
    }

    /**
     * Solo los que están vacíos. La base de datos también lo impide, por si alguien le abre un expediente en ese momento.
     */
    public function destroy(Cliente $cliente): RedirectResponse
    {
        $motivo = $cliente->motivoParaNoEliminar();

        if ($motivo === null) {
            try {
                DB::transaction(fn () => $cliente->delete());

                return redirect()->route('clientes.index')->with('aviso', Texto::sinPuntoDoble("Cliente eliminado: {$cliente->nombre}."));
            } catch (QueryException) {
                $motivo = 'Alguien acaba de añadirle algo. No se ha eliminado.';
            }
        }

        return redirect()->route('clientes.edit', $cliente)->with('problema', $motivo);
    }
}
