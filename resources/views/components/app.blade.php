@props(['titulo', 'portada' => null])
{{-- Marco de todas las pantallas cuando ya se ha entrado. --}}
<x-pagina :titulo="$titulo">
    <header class="bg-hondo text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-1 px-4 py-3 sm:px-6">
            <a href="{{ route('inicio') }}" class="flex items-center gap-2.5 rounded text-xl font-bold focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-white"><x-marca class="size-8" />{{ config('app.name') }}</a>
            <nav aria-label="Principal" class="order-last flex w-full gap-1 sm:order-none sm:w-auto">
                @foreach (['clientes' => 'Clientes', 'expedientes' => 'Expedientes', 'documentos' => 'Archivos'] as $seccion => $texto)
                    <a href="{{ route($seccion.'.index') }}" @if (request()->routeIs($seccion.'.*')) aria-current="true" @endif
                        class="rounded-md px-3 py-2 first:-ml-3 hover:bg-petroleo focus-visible:outline-3 focus-visible:outline-white aria-[current=true]:bg-petroleo aria-[current=true]:font-semibold sm:first:ml-0">{{ $texto }}</a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('salir') }}" class="ml-auto flex items-center gap-2">
                @csrf
                <span class="hidden text-[#c5d8de] md:inline">{{ auth()->user()->name }}</span>
                <button type="submit" class="cursor-pointer rounded-md px-3 py-2 hover:bg-petroleo focus-visible:outline-3 focus-visible:outline-white">Salir</button>
            </form>
        </div>
    </header>

    {{-- Una franja unida a la cabecera, para lo principal de la pantalla. --}}
    {{ $portada }}

    <main class="mx-auto max-w-6xl px-4 pt-8 pb-24 sm:px-6">
        @if (session('aviso'))
            <p role="status" class="mb-6 rounded-md bg-[#dceee4] px-4 py-3 font-semibold">{{ session('aviso') }}</p>
        @endif

        @if (session('problema'))
            <p role="alert" class="mb-6 rounded-md bg-[#fbe9e4] px-4 py-3 font-semibold text-red-800">{{ session('problema') }}</p>
        @endif

        {{ $slot }}
    </main>

    @unless (request()->routeIs('asistente.*'))
        <x-asistente />
    @endunless
</x-pagina>
