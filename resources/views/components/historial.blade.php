@props(['anotaciones'])

<ol>
    @foreach ($anotaciones as $anotacion)
        <li class="border-b border-linea py-3 last:border-0">
            <p class="whitespace-pre-line">{{ $anotacion->texto }}</p>
            <p class="text-suave">
                {{ $anotacion->tipo->etiqueta() }} del {{ $anotacion->fecha->translatedFormat('j M Y, H:i') }}.
                @if ($anotacion->duracion !== null)
                    Duró {{ max(1, (int) round($anotacion->duracion / 60)) }} min.
                @endif
                {{ $anotacion->autor?->name }}
            </p>
            <p class="mt-1 w-fit rounded px-2 text-[15px] font-semibold {{ $anotacion->para_cliente ? 'bg-[#dceee4]' : 'bg-petroleo text-white' }}">{{ $anotacion->para_cliente ? 'Se le puede contar' : 'Solo para ti' }}</p>
        </li>
    @endforeach
</ol>