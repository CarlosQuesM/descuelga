{{-- La conversación. Se pide sola cada vez que se pregunta. --}}
@foreach ([['escrito' => null, 'respuesta' => $saludo], ...$mensajes] as ['escrito' => $escrito, 'respuesta' => $respuesta])
    @if ($escrito !== null)
        <p data-escrito @if ($loop->last) id="ultimo" @endif class="mt-4 scroll-mt-4 ml-auto w-fit max-w-[85%] rounded-lg bg-petroleo px-4 py-2 wrap-anywhere text-white">{{ $escrito }}</p>
    @endif
    <div class="mt-3 rounded-lg bg-[#f2f6f7] px-4 py-3">
        <p @class(['font-semibold' => $respuesta->datos])>{{ $respuesta->texto }}</p>

        @if ($respuesta->datos)
            <ul class="mt-1">
                @foreach ($respuesta->datos as $dato)
                    <li class="border-t border-linea py-2 first:border-0">
                        <div class="flex items-start justify-between gap-3">
                            @if ($dato['url'])
                                <a href="{{ $dato['url'] }}" class="enlace whitespace-pre-line">{{ $dato['titulo'] }}</a>
                            @else
                                <span class="wrap-anywhere whitespace-pre-line">{{ $dato['titulo'] }}</span>
                            @endif
                            @if ($dato['etiqueta'] ?? null)
                                <span @class(['shrink-0 rounded-full px-2.5 py-0.5 text-sm font-semibold',
                                    'bg-[#dceee4]' => $dato['etiqueta'] === 'Abierto', 'bg-[#dfe6e9]' => $dato['etiqueta'] === 'Cerrado',
                                    'bg-[#fbe9e4] text-red-800' => ! in_array($dato['etiqueta'], ['Abierto', 'Cerrado'], true)])>{{ $dato['etiqueta'] }}</span>
                            @endif
                        </div>
                        @if ($dato['detalle'])
                            <p class="text-[15px] whitespace-pre-line text-suave">{{ $dato['detalle'] }}</p>
                        @endif
                        @if ($dato['privado'] ?? false)
                            <p class="text-[15px] font-semibold">Solo para ti</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($respuesta->ojo)
            <p class="mt-2 rounded-md bg-[#fdf3d7] px-3 py-2"><strong>Ojo:</strong> <a href="{{ $respuesta->ojo['url'] }}" class="enlace">{{ $respuesta->ojo['texto'] }}</a></p>
        @endif

        @if ($respuesta->presentar)
            <p class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                <a href="{{ route('clientes.llamada', $respuesta->cliente) }}" class="rounded-md bg-llamada px-4 py-2 font-semibold text-white hover:bg-llamada-hondo focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-[#2b8fb0]">Descolgar</a>
                <a href="{{ route('clientes.show', $respuesta->cliente) }}" class="enlace">Ver su ficha</a>
            </p>
        @endif
    </div>

    {{-- Un cambio preparado. Nada se guarda hasta pulsar el botón. --}}
    @if ($loop->last && $respuesta->propuesta)
        <form method="POST" action="{{ route('asistente.confirmar') }}" data-confirmacion class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
            @csrf
            <input type="hidden" name="clave" value="{{ $respuesta->propuesta['clave'] }}">
            @if ($respuesta->propuesta['boton'])
                <button type="submit" name="decision" value="si" class="boton">{{ $respuesta->propuesta['boton'] }}</button>
            @endif
            @if ($respuesta->propuesta['tipo'] === 'cliente')
                <a href="{{ route('clientes.create', ['dictado' => 1]) }}" data-corregir class="{{ $respuesta->propuesta['boton'] ? 'enlace' : 'boton' }}">Corregir</a>
            @endif
            <button type="submit" name="decision" value="no" class="enlace cursor-pointer rounded px-1 py-1 focus-visible:outline-3 focus-visible:outline-[#2b8fb0]">Cancelar</button>
        </form>
        <p class="mt-2 text-[15px] text-suave">Todavía no se ha guardado nada.</p>
    @endif

    {{-- Los botones, solo en la última respuesta: los de arriba ya no vienen a cuento. --}}
    @if ($loop->last && $respuesta->opciones)
        {{-- En su propio formulario: dentro del de escribir, Intro pulsaría el primero de estos botones. --}}
        <form method="POST" action="{{ route('asistente.store') }}" class="mt-3 flex flex-wrap gap-1.5">
            @csrf
            @foreach ($respuesta->opciones as $opcion)
                <button type="submit" name="{{ isset($opcion['cliente']) ? 'cliente' : 'opcion' }}" value="{{ $opcion['cliente'] ?? $opcion['texto'] }}"
                    class="boton-fila px-2.5 py-1 text-[15px] font-normal">{{ $opcion['texto'] }}</button>
            @endforeach
        </form>
    @endif
@endforeach
