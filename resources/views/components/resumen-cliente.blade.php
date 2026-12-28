@props(['expediente', 'trasLlamada' => false])
{{-- El enlace que se le manda al cliente con lo que ya se le puede contar. --}}
@php
    $enlace = $expediente->enlace;
    $vale = $enlace && ! $enlace->haCaducado();
@endphp
<section id="resumen">
    <h2 class="text-xl font-bold">{{ $trasLlamada ? '¿Le mandas el resumen por escrito?' : 'Resumen para el cliente' }}</h2>
    <p class="mt-1 text-suave">Un enlace con lo que ya le puedes contar. Nunca lleva «Solo para ti», las notas, los plazos ni los archivos.</p>

    @if ($vale)
        <div class="mt-3" data-copiar>
            <input type="text" readonly value="{{ $enlace->direccion() }}" aria-label="Enlace para el cliente" class="campo">
            <p class="mt-1 text-suave">Funciona hasta el {{ $enlace->caduca_el->translatedFormat('j \d\e F \d\e Y') }}.</p>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <button type="button" class="{{ $trasLlamada ? 'boton' : 'boton-claro' }}">Copiar enlace</button>
                @if ($expediente->cliente->correo)
                    <a href="mailto:{{ $expediente->cliente->correo }}?subject={{ rawurlencode('Resumen de su asunto: '.$expediente->titulo) }}&body={{ rawurlencode("Buenos días:\n\nAquí tiene el resumen de lo que hemos hablado:\n".$enlace->direccion()."\n\nEl enlace es personal. No lo comparta, por favor.") }}" class="boton-claro">Enviar por correo</a>
                @endif
            </div>
        </div>
    @elseif ($enlace)
        <p class="mt-3 font-semibold">El enlace que tenía ha caducado.</p>
    @endif

    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-3">
        @unless ($vale)
            <form method="POST" action="{{ route('expedientes.enlace', $expediente) }}">
                @csrf
                <button type="submit" class="{{ $trasLlamada ? 'boton' : 'boton-claro' }}" data-espera="Creando…">Crear enlace</button>
            </form>
        @endunless
        <a href="{{ route('expedientes.previa', $expediente) }}" target="_blank" class="enlace">Ver como el cliente</a>
        @if ($vale)
            <form method="POST" action="{{ route('expedientes.anular', $expediente) }}" data-confirmar="¿Anular el enlace? El cliente ya no podrá abrirlo.">
                @csrf
                @method('DELETE')
                <button type="submit" class="cursor-pointer rounded px-1 py-1 text-suave underline underline-offset-3 hover:text-red-800 focus-visible:outline-3 focus-visible:outline-[#2b8fb0]">Anular enlace</button>
            </form>
        @endif
    </div>
</section>
