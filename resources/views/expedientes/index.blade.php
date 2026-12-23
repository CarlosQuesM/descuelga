<x-app titulo="Expedientes">
    <h1 class="mb-5 text-3xl font-bold text-hondo">Expedientes</h1>

    <x-buscador :accion="route('expedientes.index')" :q="$q" texto="Buscar expedientes" ejemplo="Cliente, número, asunto o parte contraria">
        <select name="estado" aria-label="Estado" class="campo mt-0! w-auto!">
            <option value="">Todos los estados</option>
            @foreach (App\Enums\EstadoExpediente::cases() as $opcion)
                <option value="{{ $opcion->value }}" @selected($estado === $opcion)>{{ $opcion->etiqueta() }}</option>
            @endforeach
        </select>
    </x-buscador>

    @if ($expedientes->isEmpty())
        <p class="mt-8 text-lg">
            @if ($q !== '' || $estado)
                No hay ningún expediente que coincida. Prueba con menos palabras o con otro estado.
            @else
                Todavía no hay expedientes. Se abren desde la ficha de cada <a href="{{ route('clientes.index') }}" class="enlace">cliente</a>.
            @endif
        </p>
    @else
        <div class="mt-6"><x-expedientes :expedientes="$expedientes" /></div>
        <div class="mt-6">{{ $expedientes->links() }}</div>
    @endif
</x-app>
