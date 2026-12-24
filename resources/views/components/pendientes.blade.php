@props(['pendientes'])

<ul>
    @foreach ($pendientes as $pendiente)
        <li class="border-b border-linea py-3">
            <p>{{ $pendiente->texto }}</p>
            <p class="text-suave">
                {{ $pendiente->tipo->etiqueta() }}
                @if ($pendiente->fecha)
                    para el {{ $pendiente->fecha->translatedFormat('l j M Y') }}
                @endif
                @if ($pendiente->hora)
                    a las {{ substr($pendiente->hora, 0, 5) }}
                @endif
            </p>
            @if ($pendiente->fecha?->isBefore(today()))
                <p class="font-semibold text-red-800">Se ha pasado la fecha</p>
            @endif
        </li>
    @endforeach
</ul>