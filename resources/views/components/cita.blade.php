@props(['texto', 'documento' => null, 'pagina' => null, 'abrir' => null])
{{-- La frase del documento de donde sale un dato. Si el documento tiene varias páginas, dice en cuál está y lo abre por ahí. --}}
<blockquote class="my-2 border-l-4 border-linea pl-3 text-suave">
    «{{ $texto }}»
    @if ($documento)
        <a href="{{ route('documentos.show', $documento) }}" target="_blank" class="enlace">{{ $documento->nombre }}</a>
    @endif
    @if ($pagina && $abrir)
        {{-- La página va dos veces: «pagina» obliga a cargarlo otra vez y «#page» es lo que entiende el visor. --}}
        @php($direccion = route('documentos.show', ['documento' => $abrir, 'pagina' => $pagina]).'#page='.$pagina)
        <a href="{{ $direccion }}&amp;toolbar=0&amp;navpanes=0&amp;view=FitH" target="documento" class="enlace hidden font-semibold whitespace-nowrap lg:inline">Página {{ $pagina }}</a>
        <a href="{{ $direccion }}" target="_blank" class="enlace font-semibold whitespace-nowrap lg:hidden">Página {{ $pagina }}</a>
    @endif
</blockquote>
