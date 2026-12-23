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
        $this->guardar($request, $expediente->cliente, $expediente);

        return redirect()->route('expedientes.show', $expediente)->with('aviso', 'Archivo guardado.');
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

    public function destroy(Documento $documento): RedirectResponse
    {
        $documento->delete();

        return back()->with('aviso', 'Archivo eliminado.');
    }

    private function guardar(DocumentoRequest $request, Cliente $cliente, ?Expediente $expediente = null): void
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
        $documento->guardarConContenido($archivo->getContent());
    }
}
