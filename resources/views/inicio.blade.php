<x-app titulo="Inicio">
    <h1 class="text-4xl font-bold text-hondo sm:text-5xl">¿Quién llama?</h1>
    <div class="mt-5 text-lg">
        <x-buscador :accion="route('clientes.index')" texto="Buscar un cliente" ejemplo="Nombre, teléfono o NIF" />
    </div>

    <div class="mt-12 mb-4 flex flex-wrap items-end justify-between gap-3">
        <h2 class="text-2xl font-bold">Últimos expedientes</h2>
        <a href="{{ route('clientes.create') }}" class="boton-claro">Nuevo cliente</a>
    </div>
    @if ($expedientes->isEmpty())
        <p class="text-suave">Todavía no hay expedientes. Crea un cliente y ábrele el primero desde su ficha.</p>
    @else
        <x-expedientes :expedientes="$expedientes" />
    @endif
</x-app>
