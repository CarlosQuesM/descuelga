@props(['anotaciones'])

<ol>
    @foreach ($anotaciones as $anotacion)
        <li class="border-b border-linea py-3">
            <p class="whitespace-pre-line">{{ $anotacion->texto }}</p>
            <p class="text-suave">
                {{ $anotacion->tipo->etiqueta() }} del {{ $anotacion->fecha->translatedFormat('j M Y, H:i') }}.
                {{ $anotacion->autor?->name }}
            </p>
            <p class="font-semibold">{{ $anotacion->para_cliente ? 'Se le puede contar' : 'Solo para ti' }}</p>
        </li>
    @endforeach
</ol>