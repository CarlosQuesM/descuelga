@props(['texto', 'documento' => null])
{{-- La frase del documento de donde sale un dato. --}}
<blockquote class="my-2 border-l-4 border-linea pl-3 text-suave">
    «{{ $texto }}»
    @if ($documento)
        <a href="{{ route('documentos.show', $documento) }}" target="_blank" class="enlace">{{ $documento->nombre }}</a>
    @endif
</blockquote>
