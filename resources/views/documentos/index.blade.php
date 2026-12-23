<x-app titulo="Archivos">
    <h1 class="mb-5 text-3xl font-bold text-hondo">Archivos</h1>

    <x-buscador :accion="route('documentos.index')" :q="$q" texto="Buscar archivos" ejemplo="Nombre del archivo, cliente o asunto" />

    @if ($documentos->isEmpty())
        <p class="mt-8 text-lg">
            @if ($q !== '')
                No hay ningún archivo que coincida con «{{ $q }}». Prueba con el nombre del cliente.
            @else
                Todavía no hay archivos. Se suben desde la ficha del cliente o del expediente.
            @endif
        </p>
    @else
        <div class="mt-6 rounded-md bg-white px-5 py-2"><x-documentos :documentos="$documentos" con-cliente con-expediente /></div>
        <div class="mt-6">{{ $documentos->links() }}</div>
    @endif
</x-app>
