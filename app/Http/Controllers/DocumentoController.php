<?php

namespace App\Http\Controllers;

use App\Enums\TipoArchivo;
use App\Http\Requests\DocumentoRequest;
use App\Models\Cliente;
use App\Models\Documento;
use App\Models\Expediente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\HeaderUtils;

class DocumentoController extends Controller
{
    public function index(Request $request): View
    {
        $q = $this->textoBuscado($request);

        return view('documentos.index', [
            'q' => $q,
            'documentos' => Documento::buscar($q)
                ->with('cliente', 'expediente')
                ->latest('id')
                ->simplePaginate(20)
                ->withQueryString(),
        ]);
    }

    public function guardarEnCliente(DocumentoRequest $request, Cliente $cliente): RedirectResponse
    {
        $this->guardar($request, $cliente);

        return redirect()->route('clientes.show', $cliente)->with('aviso', 'Archivo guardado.');
    }

    public function guardarEnExpediente(DocumentoRequest $request, Expediente $expediente): RedirectResponse
    {
        // El cliente sale del expediente: así un archivo nunca queda en el expediente de otra persona.
        $documento = $this->guardar($request, $expediente->cliente, $expediente);

        return redirect()->route('expedientes.show', [$expediente, 'ver' => 'archivos'])->with('aviso',
            $documento->estaSinRevisar() && $documento->sePuedeLeer() ? 'Archivo guardado. ¿Quieres que la IA lo lea ahora?' : 'Archivo guardado.');
    }

    /**
     * Abre el documento en el navegador, o lo descarga si es un Word.
     */
    public function show(Documento $documento): Response
    {
        $nombre = str_replace(['/', '\\', '%'], '-', $documento->nombreDeArchivo());

        return response($documento->contenido(), 200, [
            'Content-Type' => $documento->tipo->mime(),
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $documento->tipo->seVeEnElNavegador() ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
                $nombre,
                Str::ascii($nombre), // Para navegadores que no entienden tildes en el nombre.
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store', // Que no quede copia en un ordenador compartido.
        ]);
    }

    /**
     * Quita el aviso de una notificación que ya se ha mirado y no tiene nada que apuntar.
     */
    public function revisado(Request $request, Documento $documento): RedirectResponse
    {
        $documento->marcarRevisado();
        $request->session()->forget("lecturas.{$documento->id}");

        return ($request->boolean('volver_a_la_ficha') ? redirect()->route('expedientes.show', $documento->expediente_id) : back())
            ->with('aviso', "Revisado: {$documento->nombre}");
    }

    public function destroy(Documento $documento): RedirectResponse
    {
        $documento->delete();

        return back()->with('aviso', 'Archivo eliminado.');
    }

    private function guardar(DocumentoRequest $request, Cliente $cliente, ?Expediente $expediente = null): Documento
    {
        $archivo = $request->file('archivo');

        $documento = new Documento([
            'nombre' => $request->validated('nombre') ?: Str::limit($archivo->getClientOriginalName(), 150, ''),
            'categoria' => $request->validated('categoria'),
        ]);
        $documento->tipo = TipoArchivo::reconocer($archivo->getRealPath());
        $documento->cliente()->associate($cliente);
        $documento->expediente()->associate($expediente);
        $documento->subido_por_id = $request->user()->id;
        $documento->revisado_el = null;
        $documento->guardarConContenido($archivo->getContent());

        return $documento;
    }
}
