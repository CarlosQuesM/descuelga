@props(['pendientes', 'conExpediente' => false])

<ul>
    @foreach ($pendientes as $pendiente)
        <li class="flex items-start gap-x-4 border-b border-linea py-3 last:border-0">
            <div class="min-w-0 flex-1">
                <p class="font-semibold">{{ $pendiente->texto }}</p>
                @if ($conExpediente)
                    <a href="{{ route('expedientes.show', $pendiente->expediente) }}" class="enlace">{{ $pendiente->expediente->cliente->nombre }}: {{ $pendiente->expediente->titulo }}</a>
                @endif
                <p class="text-suave">
                    {{ $pendiente->tipo->etiqueta() }}
                    @if ($pendiente->fecha)
                        para el <span class="font-semibold text-tinta">{{ $pendiente->fecha->translatedFormat('l j M Y') }}</span>
                    @endif
                    @if ($pendiente->hora)
                        a las {{ substr($pendiente->hora, 0, 5) }}
                    @endif
                </p>
                @unless ($conExpediente || $pendiente->hecho_el)
                    <a href="{{ route('pendientes.edit', $pendiente) }}" class="enlace" aria-label="Corregir: {{ $pendiente->texto }}">Corregir</a>
                @endunless
                @if ($pendiente->cita)
                    <details>
                        <summary class="enlace w-fit cursor-pointer">Ver de dónde sale</summary>
                        <x-cita :texto="$pendiente->cita" :documento="$pendiente->documento" />
                    </details>
                @endif
                @if ($pendiente->hecho_el)
                    <p class="font-semibold">Hecho el {{ $pendiente->hecho_el->translatedFormat('j M Y, H:i') }}</p>
                @elseif ($pendiente->fecha?->isBefore(today()))
                    <p class="font-semibold text-red-800">Se ha pasado la fecha</p>
                @elseif ($pendiente->fecha?->isToday())
                    <p class="font-semibold">Es hoy</p>
                @endif
            </div>
            @if ($pendiente->hecho_el)
                <form method="POST" action="{{ route('pendientes.reabrir', $pendiente) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="boton-fila" aria-label="Volver a poner pendiente: {{ $pendiente->texto }}">Volver a poner</button>
                </form>
            @else
                <form method="POST" action="{{ route('pendientes.hecho', $pendiente) }}">
                    @csrf
                    <button type="submit" class="boton-fila" aria-label="Marcar como hecho: {{ $pendiente->texto }}">Hecho</button>
                </form>
            @endif
        </li>
    @endforeach
</ul>
