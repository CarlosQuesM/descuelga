@props(['expedientes', 'conCliente' => true, 'estrecho' => false])
{{-- Lista de expedientes. La franja lleva el color de la jurisdicción, como la pestaña de la carpetilla. --}}
<ul class="space-y-2">
    @foreach ($expedientes as $expediente)
        <li class="relative flex flex-wrap items-center gap-x-6 gap-y-1 rounded-md border-l-8 bg-white px-4 py-3 hover:bg-claro" style="border-color: {{ $expediente->jurisdiccion->color() }}">
            <div class="min-w-0 {{ $estrecho ? 'basis-full' : 'flex-1 basis-64' }}">
                <a href="{{ route('expedientes.show', $expediente) }}" class="text-lg font-semibold after:absolute after:inset-0">{{ $expediente->titulo }}</a>
                <p class="text-suave">
                    @if ($conCliente) {{ $expediente->cliente->nombre }}@if ($expediente->contrario), @endif @endif
                    @if ($expediente->contrario) contra {{ $expediente->contrario }} @endif
                </p>
            </div>
            <p class="text-suave">{{ $expediente->jurisdiccion->etiqueta() }} {{ $expediente->numero }}</p>
            <p class="font-semibold {{ $estrecho ? '' : 'sm:w-44' }}">{{ $expediente->estado->etiqueta() }}</p>
        </li>
    @endforeach
</ul>
