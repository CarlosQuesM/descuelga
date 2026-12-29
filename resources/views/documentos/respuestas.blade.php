{{-- Las preguntas hechas a un documento. También se pide sola, al preguntar sin recargar la página. --}}
@foreach ($respuestas as $respuesta)
    <article class="border-t border-linea py-4">
        <p class="font-semibold">{{ $respuesta->pregunta }}</p>
        @if ($respuesta->texto)
            <p class="mt-1 text-lg">{{ $respuesta->texto }}</p>
        @else
            <p class="mt-1">{{ $respuesta->aviso }}</p>
        @endif
        @foreach ($respuesta->citas as $cita)
            <x-cita :texto="$cita" :pagina="$respuesta->paginas[$cita] ?? null" :abrir="$documento" />
        @endforeach
        @if ($respuesta->enviada && $respuesta->enviada !== $respuesta->pregunta)
            <p class="mt-2 text-sm text-suave">A la IA le ha llegado: «{{ $respuesta->enviada }}»</p>
        @endif
    </article>
@endforeach
