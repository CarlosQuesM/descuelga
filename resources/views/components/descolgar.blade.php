@props(['cliente', 'conTexto' => false])
{{-- El único botón verde de la aplicación. --}}
<a href="{{ route('clientes.llamada', $cliente) }}" data-descolgar title="Descolgar" aria-label="Descolgar: {{ $cliente->nombre }}"
    {{ $attributes->class([$conTexto ? 'flex items-center gap-2 rounded-md px-5 py-2.5 font-semibold' : 'grid size-12 place-items-center rounded-full', 'shrink-0 bg-llamada text-white hover:bg-llamada-hondo focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-[#2b8fb0]']) }}>
    <svg viewBox="0 0 24 24" class="w-6 fill-current" aria-hidden="true"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.2.4 2.4.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1z" /></svg>
    @if ($conTexto) Descolgar @endif
</a>
