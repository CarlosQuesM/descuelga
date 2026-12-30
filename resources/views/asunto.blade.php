<x-pagina titulo="Su asunto">
    @if ($caduca === null)
        <p class="bg-[#fdf3d7] px-5 py-3 text-center font-semibold">Así lo verá el cliente.</p>
    @endif
    <header class="bg-hondo text-white">
        <div class="mx-auto max-w-xl px-5 py-4">
            <h1 class="text-xl font-bold">{{ $nombre }}</h1>
            <p class="text-[#c5d8de]">{{ $titulo }}@if ($contrario), contra {{ $contrario }}@endif</p>
        </div>
    </header>

    <main class="mx-auto max-w-xl space-y-4 px-4 py-5">
        <section class="rounded-lg bg-white px-5 py-5">
            <h2 class="font-bold text-petroleo">Cómo va su asunto</h2>
            <ol class="mt-4 space-y-3">
                @foreach (App\Enums\EstadoExpediente::cases() as $paso)
                    @php($pasado = $paso->posicion() < $estado->posicion())
                    <li class="flex items-center gap-3 {{ $paso->posicion() > $estado->posicion() ? 'text-suave' : '' }}" @if ($paso === $estado) aria-current="step" @endif>
                        <span aria-hidden="true" class="grid size-6 shrink-0 place-items-center rounded-full text-sm font-bold text-white {{ $pasado ? 'bg-petroleo' : ($paso === $estado ? 'bg-llamada' : 'border-2 border-linea') }}">{{ $pasado ? '✓' : '' }}</span>
                        <span class="{{ $paso === $estado ? 'font-bold' : '' }}">{{ $paso->etiqueta() }}</span>
                        @if ($paso === $estado)
                            <span class="rounded bg-[#dceee4] px-2 text-sm font-semibold">Ahora</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="rounded-lg bg-white px-5 py-5 {{ $citas->isNotEmpty() ? 'border-l-8 border-llamada' : '' }}">
            <h2 class="font-bold text-petroleo">{{ $citas->count() > 1 ? 'Sus próximas citas' : 'Su próxima cita' }}</h2>
            @forelse ($citas as $cita)
                <p class="mt-2 text-2xl leading-tight font-bold first-letter:uppercase">{{ $cita['fecha']->translatedFormat('l j \d\e F \d\e Y') }}@if ($cita['hora']), a las {{ $cita['hora'] }}@endif</p>
            @empty
                <p class="mt-2">{{ $faltaElJuicio ? 'Ya hay fecha de juicio. Su abogado le dirá el día y la hora.' : 'No tiene ninguna cita con el tribunal por ahora.' }}</p>
            @endforelse
            @if ($citas->isNotEmpty() && $organo)
                <p class="mt-2 text-suave">{{ $organo }}</p>
            @endif
        </section>

        @if ($llevar->isNotEmpty())
            <section class="rounded-lg bg-white px-5 py-5">
                <h2 class="font-bold text-petroleo">Lo que necesitamos de usted</h2>
                <ul class="mt-1">
                    @foreach ($llevar as $cosa)
                        <li class="border-b border-linea py-3 last:border-0 last:pb-0">{{ $cosa }}</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($punto)
            <section class="rounded-lg bg-white px-5 py-5">
                <h2 class="font-bold text-petroleo">Lo que le cuenta su abogado</h2>
                <p class="mt-2 text-lg whitespace-pre-line">{{ $punto }}</p>
            </section>
        @endif

        @if ($caduca)
            <p class="px-1 text-sm text-suave">Este enlace es personal: no lo comparta. Deja de funcionar el {{ $caduca->translatedFormat('j \d\e F \d\e Y') }}.</p>
        @endif
    </main>
</x-pagina>
