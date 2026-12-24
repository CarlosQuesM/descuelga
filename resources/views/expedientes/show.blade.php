<x-app :titulo="$expediente->titulo.' '.$expediente->numero">
    {{-- La carpetilla: la pestaña y el borde llevan el color de la jurisdicción. --}}
    <div style="--carpeta: {{ $expediente->jurisdiccion->color() }}">
        <p class="ml-5 inline-block rounded-t-lg bg-(--carpeta) px-5 pt-2 pb-2 font-semibold">{{ $expediente->jurisdiccion->etiqueta() }} {{ $expediente->numero }}</p>

        <article class="rounded border-t-6 border-(--carpeta) bg-white">
            <header class="flex flex-wrap items-start justify-between gap-x-8 gap-y-4 border-b border-linea px-5 py-5 sm:px-8">
                <div>
                    <h1 class="text-3xl font-bold text-hondo">{{ $expediente->titulo }}</h1>
                    <p class="mt-1 text-lg">
                        <a href="{{ route('clientes.show', $expediente->cliente) }}" class="enlace font-semibold">{{ $expediente->cliente->nombre }}</a>@if ($expediente->contrario)
                            contra {{ $expediente->contrario }}
                        @endif
                    </p>
                </div>
                <a href="{{ route('expedientes.edit', $expediente) }}" class="boton-claro">Editar expediente</a>

                <ol class="flex w-full flex-wrap gap-x-3 gap-y-1" aria-label="Estado del expediente">
                    @foreach (App\Enums\EstadoExpediente::cases() as $paso)
                        <li @if ($paso === $expediente->estado) aria-current="step" @endif
                            @class([
                                'flex items-center gap-3',
                                'font-bold text-petroleo' => $paso === $expediente->estado,
                                'text-suave' => $paso->posicion() > $expediente->estado->posicion(),
                            ])>
                            {{ $paso->etiqueta() }}
                            @unless ($loop->last)
                                <span aria-hidden="true" class="w-4 border-t-2 border-linea"></span>
                            @endunless
                        </li>
                    @endforeach
                </ol>
            </header>

            <div class="grid lg:grid-cols-[1.55fr_1fr]">
                <div class="px-5 py-7 sm:px-8">
                    <section>
                        <h2 class="text-xl font-bold text-petroleo">Puedes contarle</h2>
                        @if ($expediente->punto)
                            <p class="mt-2 max-w-[32em] text-2xl leading-snug whitespace-pre-line">{{ $expediente->punto }}</p>
                        @else
                            <p class="mt-2 text-suave">Falta escribir en qué punto está. <a href="{{ route('expedientes.edit', $expediente) }}#punto" class="enlace">Escribirlo ahora</a></p>
                        @endif
                    </section>

                        <section class="mt-10">
                            <h2 class="border-b border-linea pb-2 text-xl font-bold">Vence pronto</h2>
                        @if ($vencePronto->isEmpty())
                            <p class="mt-3 text-suave">No hay nada con fecha.</p>
                        @else
                            <x-pendientes :pendientes="$vencePronto" />
                        @endif
                    </section>

                    <section class="mt-10">
                        <h2 class="border-b border-linea pb-2 text-xl font-bold">Falta por pedir</h2>
                        @if ($porPedir->isEmpty())
                            <p class="mt-3 text-suave">No hay nada que pedirle al cliente.</p>
                        @else
                            <x-pendientes :pendientes="$porPedir" />
                        @endif
                    </section>

                    @if ($hechos->isNotEmpty())
                        <details class="mt-6">
                            <summary class="enlace cursor-pointer">Ver lo que ya está hecho ({{ $hechos->count() }})</summary>
                            <x-pendientes :pendientes="$hechos" />
                        </details>
                    @endif

                    <section class="mt-10">
                        <h2 class="border-b border-linea pb-2 text-xl font-bold">Archivos</h2>
                        @if ($documentos->isEmpty())
                            <p class="mt-3 text-suave">Este expediente todavía no tiene archivos.</p>
                        @else
                            <x-documentos :documentos="$documentos" />
                        @endif
                    </section>

                        <section class="mt-10">
                        <h2 class="border-b border-linea pb-2 text-xl font-bold">Historial</h2>
                            <form method="POST" action="{{ route('expedientes.anotaciones', $expediente) }}" class="space-y-3 border-b border-linea py-4">
                            @csrf
                            <x-campo nombre="texto" texto="Nueva nota" filas="3" maxlength="5000" obligatorio />
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="para_cliente" value="1" @checked(old('para_cliente'))>
                                Se le puede contar al cliente
                            </label>
                            <button type="submit" class="boton" data-espera="Guardando…">Guardar nota</button>
                        </form>
                        @if ($anotaciones->isEmpty())
                            <p class="mt-3 text-suave">Todavía no hay nada apuntado.</p>
                        @else
                            <x-historial :anotaciones="$anotaciones" />
                        @endif
                    </section>
                </div>

                <div class="flex flex-col">
                    <section class="bg-petroleo px-5 py-7 text-white sm:px-7">
                        <h2 class="flex items-center gap-2 text-xl font-bold">
                            <svg viewBox="0 0 24 24" class="w-5 fill-current" aria-hidden="true"><path d="M17 9V7A5 5 0 0 0 7 7v2H5v13h14V9zM9 7a3 3 0 0 1 6 0v2H9z" /></svg>
                            Solo para ti
                        </h2>
                        <p class="mt-3 whitespace-pre-line">{{ $expediente->notas_internas ?: 'No hay nada anotado.' }}</p>
                    </section>

                    <div class="flex-1 bg-[#f2f6f7] px-5 py-7 sm:px-7">
                        <dl class="space-y-3">
                            @foreach (['Juzgado o tribunal' => $expediente->organo, 'Número de autos' => $expediente->autos, 'Responsable' => $expediente->responsable?->name] as $dato => $valor)
                                @if ($valor)
                                    <div><dt class="text-suave">{{ $dato }}</dt><dd>{{ $valor }}</dd></div>
                                @endif
                            @endforeach
                        </dl>
                        <section class="mt-8">
                            <h2 class="mb-3 text-xl font-bold">Apuntar un pendiente</h2>
                            <x-nuevo-pendiente :accion="route('expedientes.pendientes', $expediente)" />
                        </section>
                        <section class="mt-8">
                            <h2 class="mb-3 text-xl font-bold">Subir un archivo</h2>
                            <x-subir-archivo :accion="route('expedientes.archivos', $expediente)" />
                        </section>
                    </div>
                </div>
            </div>
        </article>
    </div>
</x-app>
