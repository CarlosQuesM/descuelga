@php
    $elegido = (int) old('expediente_id', $expedientes->first()->id);
@endphp
<x-pagina :titulo="'Llamada: '.$cliente->nombre">
    <div data-llamada data-segundos="{{ (int) old('duracion') }}">
        <header class="sticky top-0 z-10 bg-hondo text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-5 gap-y-1 px-4 py-3 sm:px-6">
                <div class="min-w-0 flex-1 basis-60">
                    <h1 class="text-2xl font-bold">{{ $cliente->nombre }}</h1>
                    <p class="text-[#c5d8de]">
                        {{ $cliente->telefono }}
                        <span class="hidden sm:inline">Cliente desde {{ $cliente->created_at->translatedFormat('F \d\e Y') }}</span>
                    </p>
                </div>
                <time data-reloj class="text-2xl tabular-nums">00:00</time>
                <a href="{{ route('clientes.show', $cliente) }}" class="rounded-md px-3 py-2 underline underline-offset-3 hover:bg-petroleo focus-visible:outline-3 focus-visible:outline-white">Salir sin guardar</a>
                <button type="submit" form="colgar" data-espera="Guardando…" class="cursor-pointer rounded-md bg-white px-5 py-2.5 font-bold text-hondo hover:bg-claro focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-white disabled:cursor-wait disabled:opacity-60">Colgar y guardar</button>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-7 sm:px-6">
            {{-- Una pestaña por asunto. Al cambiar no se recarga la página: ni se pierde la nota ni se para el reloj. --}}
            <div role="group" aria-label="Asuntos de {{ $cliente->nombre }}" class="flex flex-wrap items-end gap-1.5 px-2 sm:px-5">
                @foreach ($expedientes as $expediente)
                    <button type="button" data-pestana="{{ $expediente->id }}" aria-pressed="{{ $expediente->id === $elegido ? 'true' : 'false' }}"
                        style="background: {{ $expediente->jurisdiccion->color() }}"
                        class="cursor-pointer rounded-t-lg px-2.5 py-2 font-semibold sm:px-4 hover:pb-2.5 focus-visible:outline-3 focus-visible:outline-[#2b8fb0] aria-pressed:pb-3.5">{{ $expediente->jurisdiccion->etiqueta() }} {{ $expediente->numero }}</button>
                @endforeach
            </div>

            <div class="grid rounded bg-white lg:grid-cols-[1.55fr_1fr] lg:grid-rows-[auto_auto_1fr]">
                @foreach ($expedientes as $expediente)
                    @php
                        $porPedir = $expediente->pendientes->where('tipo', App\Enums\TipoPendiente::Pedir);
                        $promesas = $expediente->pendientes->where('tipo', App\Enums\TipoPendiente::Promesa);
                        $vistas = $expediente->pendientes->where('tipo', App\Enums\TipoPendiente::Vista)->filter(fn ($vista) => $vista->fecha->gte(today()));
                        $ultima = $expediente->anotaciones->first();
                    @endphp
                    <div data-asunto="{{ $expediente->id }}" class="contents" @if ($expediente->id !== $elegido) hidden @endif>
                        <div class="flex flex-wrap items-center justify-between gap-x-8 gap-y-3 border-t-6 border-b border-b-linea px-5 py-5 sm:px-8 lg:col-span-2" style="border-top-color: {{ $expediente->jurisdiccion->color() }}">
                            <div>
                                <h2 class="text-2xl font-bold">{{ $expediente->titulo }}</h2>
                                @if ($expediente->contrario)
                                    <p class="text-suave">Contra {{ $expediente->contrario }}</p>
                                @endif
                            </div>
                            <x-pasos :estado="$expediente->estado" class="w-full lg:w-auto" />
                        </div>

                        <div class="px-5 py-7 sm:px-8 lg:row-span-2">
                            <h3 class="text-xl font-bold text-petroleo">Puedes contarle</h3>
                            <p class="mt-2 max-w-[30em] text-2xl leading-snug whitespace-pre-line sm:text-3xl sm:leading-snug">{{ $expediente->punto ?: 'Nadie ha escrito todavía en qué punto está. Dile que lo miras y le llamas.' }}</p>
                            @foreach ($vistas as $vista)
                                <p class="mt-4 border-l-4 border-llamada pl-4 text-lg">Juicio o vista: <strong>{{ $vista->fecha->translatedFormat('l j \d\e F \d\e Y') }}@if ($vista->hora), a las {{ substr($vista->hora, 0, 5) }}@endif</strong></p>
                            @endforeach
                            @foreach ($promesas as $promesa)
                                <p class="mt-4 border-l-4 border-petroleo pl-4 text-lg">Le prometiste: <strong>{{ $promesa->texto }}</strong>, para el {{ $promesa->fecha->translatedFormat('l j M Y') }}</p>
                            @endforeach
                            @foreach ($expediente->documentos->filter->estaSinRevisar() as $documento)
                                <p class="mt-4 rounded-md bg-[#fdf3d7] px-4 py-3"><strong>Ojo:</strong> <a href="{{ route('documentos.show', $documento) }}" target="_blank" class="enlace font-semibold">{{ $documento->nombre }}</a> está sin revisar. Puede que esto haya cambiado.</p>
                            @endforeach

                            @if ($porPedir->isNotEmpty())
                                <h3 class="mt-9 border-b border-linea pb-2 text-xl font-bold">Pídele</h3>
                                <ul>
                                    @foreach ($porPedir as $pendiente)
                                        <li class="border-b border-linea py-3">{{ $pendiente->texto }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            @if ($expediente->documentos->isNotEmpty())
                                <h3 class="mt-9 border-b border-linea pb-2 text-xl font-bold">Sus documentos</h3>
                                <ul>
                                    @foreach ($expediente->documentos as $documento)
                                        <li class="flex flex-wrap justify-between gap-x-5 border-b border-linea py-3">
                                            <a href="{{ route('documentos.show', $documento) }}" target="_blank" class="enlace">{{ $documento->nombre }}</a>
                                            <span class="text-suave">{{ $documento->created_at->translatedFormat('j M Y') }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <x-solo-para-ti :texto="$expediente->notas_internas">
                            @if ($ultima)
                                <h3 class="mt-4 border-t border-white/25 pt-3 font-bold">Última llamada, {{ $ultima->fecha->translatedFormat('j M Y') }}</h3>
                                <p class="whitespace-pre-line">{{ $ultima->texto }}</p>
                            @endif
                        </x-solo-para-ti>
                    </div>
                @endforeach

                <form id="colgar" method="POST" action="{{ route('clientes.colgar', $cliente) }}" class="space-y-5 bg-[#f2f6f7] px-5 py-7 sm:px-7">
                    @csrf
                    <input type="hidden" name="expediente_id" value="{{ $elegido }}">
                    <input type="hidden" name="duracion">
                    <x-campo nombre="texto" texto="Qué habéis hablado" filas="5" maxlength="5000" placeholder="Escribe mientras hablas. Se guarda al colgar." />
                    <x-campo nombre="promesa" texto="Qué le has prometido" maxlength="500" placeholder="Enviarle copia de la demanda" />
                    <x-campo nombre="fecha" texto="Para cuándo" tipo="date" :valor="today()->addWeekdays(2)->toDateString()" ayuda="Si le prometes algo, saldrá en «Vence pronto» hasta que lo cumplas." />
                </form>
            </div>
        </main>
    </div>
</x-pagina>
