<x-app titulo="Clientes">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold text-hondo">Clientes</h1>
        <a href="{{ route('clientes.create') }}" class="boton">Nuevo cliente</a>
    </div>

    <x-buscador :accion="route('clientes.index')" :q="$q" texto="Buscar clientes" ejemplo="Nombre, teléfono, correo o NIF" />

    @fragment('resultados')
    @if ($clientes->isEmpty())
        <p class="mt-8 text-lg">
            @if ($q !== '')
                No hay ningún cliente que coincida con «{{ $q }}». Prueba con menos letras o con el teléfono.
            @else
                Todavía no hay clientes. Crea el primero para empezar.
            @endif
        </p>
    @else
        <ul class="mt-6 overflow-hidden rounded-md bg-white">
            @foreach ($clientes as $cliente)
                <li class="relative flex flex-wrap items-center gap-x-6 gap-y-1 border-b border-linea px-4 py-3 last:border-b-0 hover:bg-claro">
                    <a href="{{ route('clientes.show', $cliente) }}" class="min-w-0 flex-1 basis-60 text-lg font-semibold after:absolute after:inset-0">{{ $cliente->nombre }}</a>
                    <p class="text-suave sm:w-36">{{ $cliente->telefono }}</p>
                    <p class="text-suave sm:w-36">{{ trans_choice('{0} Sin expedientes|{1} 1 expediente|[2,*] :count expedientes', $cliente->expedientes_count) }}</p>
                    @if ($cliente->expedientes_count > 0)
                        <x-descolgar :cliente="$cliente" class="relative z-1" />
                    @else
                        <span class="w-12"></span>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $clientes->links() }}</div>
    @endif
    @endfragment
</x-app>
