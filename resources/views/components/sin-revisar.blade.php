@props(['documentos', 'conCliente' => false])
{{-- Notificaciones que alguien ha subido y nadie ha revisado. Pueden llevar un plazo, así que no se esconden. --}}
@foreach ($documentos as $documento)
    <div {{ $attributes->class('flex flex-wrap items-center justify-between gap-x-6 gap-y-3 bg-[#fdf3d7] px-5 py-4 sm:px-8') }}>
        <div>
            <p class="text-lg">
                <a href="{{ route('documentos.show', $documento) }}" @if ($documento->tipo->seVeEnElNavegador()) target="_blank" @endif class="enlace font-bold">{{ $documento->nombre }}</a>
                @if ($conCliente)
                    de <a href="{{ route('expedientes.show', $documento->expediente_id) }}" class="enlace">{{ $documento->cliente->nombre }}</a>
                @endif
                está sin revisar.
            </p>
            <p class="text-suave">Archivo subido{{ $documento->subidoPor ? ' por '.$documento->subidoPor->name : '' }} el {{ $documento->created_at->translatedFormat('j \d\e F') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            @if ($documento->sePuedeLeer())
                <form method="POST" action="{{ route('documentos.leer', $documento) }}">
                    @csrf
                    <button type="submit" class="boton" data-espera="Leyendo…" aria-label="Leer con IA {{ $documento->nombre }}">Leer con IA</button>
                </form>
            @endif
            <form method="POST" action="{{ route('documentos.revisado', $documento) }}">
                @csrf
                <button type="submit" class="cursor-pointer rounded px-1 py-1 underline underline-offset-3 focus-visible:outline-3 focus-visible:outline-[#2b8fb0]" aria-label="Ya está revisado: {{ $documento->nombre }}">Ya está revisado</button>
            </form>
        </div>
    </div>
@endforeach
