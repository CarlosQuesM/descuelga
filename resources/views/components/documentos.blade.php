@props(['documentos', 'conCliente' => false, 'conExpediente' => false])
<ul>
    @foreach ($documentos as $documento)
        <li class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-linea py-3 last:border-0 sm:gap-x-5">
            <div class="min-w-0 flex-1 basis-60">
                <a href="{{ route('documentos.show', $documento) }}" @if ($documento->tipo->seVeEnElNavegador()) target="_blank" @endif class="enlace font-semibold break-words">{{ $documento->nombre }}</a>
                <p class="text-suave">
                    {{ $documento->categoria->etiqueta() }}, {{ $documento->tamanoLegible() }}, {{ $documento->created_at->translatedFormat('j M Y') }}
                </p>
            </div>
            @if ($conCliente)
                <a href="{{ route('clientes.show', $documento->cliente) }}" class="text-petroleo hover:underline sm:w-48">{{ $documento->cliente->nombre }}</a>
            @endif
            @if ($conExpediente && $documento->expediente)
                <a href="{{ route('expedientes.show', $documento->expediente) }}" class="text-petroleo hover:underline sm:w-24">{{ $documento->expediente->numero }}</a>
            @endif
            @if ($documento->sePuedeLeer())
                <form method="POST" action="{{ route('documentos.leer', $documento) }}">
                    @csrf
                    <button type="submit" class="boton-fila" data-espera="Leyendo…" aria-label="Leer con IA {{ $documento->nombre }}">Leer con IA</button>
                </form>
            @endif
            <form method="POST" action="{{ route('documentos.destroy', $documento) }}" data-confirmar="¿Eliminar «{{ $documento->nombre }}»? No se puede deshacer.">
                @csrf
                @method('DELETE')
                <button type="submit" aria-label="Eliminar {{ $documento->nombre }}" class="cursor-pointer rounded px-2 py-1 text-suave hover:text-red-800 focus-visible:outline-3 focus-visible:outline-[#2b8fb0]">Eliminar</button>
            </form>
        </li>
    @endforeach
</ul>
