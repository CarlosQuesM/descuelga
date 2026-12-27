<x-app :titulo="'Lectura de '.$documento->nombre">
    <header class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3">
        <div>
            <h1 class="text-3xl font-bold text-hondo">{{ $documento->nombre }}</h1>
            <p class="mt-1 text-lg">
                <a href="{{ route('expedientes.show', $documento->expediente) }}" class="enlace">{{ $documento->expediente->cliente->nombre }}: {{ $documento->expediente->titulo }}</a>
            </p>
        </div>
        <form method="POST" action="{{ route('documentos.leer', $documento) }}">
            @csrf
            <button type="submit" class="boton-claro" data-espera="Leyendo…">Volver a leer</button>
        </form>
    </header>

    <p class="mt-6 rounded-md bg-[#fdf3d7] px-4 py-3">
        <strong>{{ $lectura->conIa ? 'Propuesta de la IA.' : 'Fechas encontradas.' }}</strong>
        Compruébala con el documento: todavía no se ha guardado nada.
    </p>
    @foreach ($lectura->avisos as $aviso)
        <p class="mt-3 rounded-md bg-[#fbe9e4] px-4 py-3">{{ $aviso }}</p>
    @endforeach

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
        <div class="rounded bg-white px-5 py-7 sm:px-8">
            @if ($lectura->resumen)
                <section class="mb-9">
                    <h2 class="text-xl font-bold text-petroleo">Qué dice</h2>
                    <p class="mt-2 text-lg">{{ $lectura->resumen }}</p>
                </section>
            @endif

            <section>
                <h2 class="border-b border-linea pb-2 text-xl font-bold">Fechas</h2>
                @forelse ($lectura->fechas as $fecha)
                    <article class="border-b border-linea py-4">
                        <h3 class="font-semibold">{{ $fecha['texto'] }}</h3>
                        <p class="text-lg">
                            {{ App\Enums\TipoPendiente::from($fecha['tipo'])->etiqueta() }}:
                            <strong>{{ $fecha['antes'] ? 'antes del ' : '' }}{{ Illuminate\Support\Carbon::parse($fecha['fecha'])->translatedFormat('l j \d\e F \d\e Y') }}@if ($fecha['hora']), a las {{ $fecha['hora'] }}@endif</strong>
                        </p>
                        @if ($fecha['antes'])
                            <p class="font-semibold text-red-800">Ojo: ese día ya es tarde.</p>
                        @endif
                        <x-cita :texto="$fecha['cita']" />
                    </article>
                @empty
                    <p class="mt-3 text-suave">No se ha encontrado ninguna fecha pendiente.</p>
                @endforelse
            </section>

            @if ($lectura->contar)
                <section class="mt-9">
                    <h2 class="text-xl font-bold text-petroleo">Puedes contarle</h2>
                    <p class="mt-2 text-xl leading-snug">{{ $lectura->contar }}</p>
                </section>
            @endif

            @if ($lectura->pedir)
                <section class="mt-9">
                    <h2 class="border-b border-linea pb-2 text-xl font-bold">Pídele</h2>
                    @foreach ($lectura->pedir as $cosa)
                        <article class="border-b border-linea py-4">
                            <h3 class="font-semibold">{{ $cosa['texto'] }}</h3>
                            <x-cita :texto="$cosa['cita']" />
                        </article>
                    @endforeach
                </section>
            @endif

            @if ($lectura->enviado)
                <details class="mt-9">
                    <summary class="enlace cursor-pointer">Lo que se ha enviado a la IA</summary>
                    <p class="mt-3 text-suave">Los datos personales se tapan antes de enviar el texto. Las marcas entre corchetes son esos datos.</p>
                    <p class="mt-3 rounded-md bg-[#f2f6f7] px-4 py-3 whitespace-pre-line">{{ $lectura->enviado }}</p>
                </details>
            @endif
        </div>

        <div class="lg:sticky lg:top-6">
            {{-- En el móvil no cabe al lado: se abre aparte. --}}
            <a href="{{ route('documentos.show', $documento) }}" target="_blank" class="enlace">Abrir el documento en otra pestaña</a>
            <iframe src="{{ route('documentos.show', $documento) }}#toolbar=0&navpanes=0&view=FitH" title="{{ $documento->nombre }}" loading="lazy" class="mt-3 hidden h-[80vh] w-full rounded border border-linea bg-white lg:block"></iframe>
        </div>
    </div>
</x-app>
