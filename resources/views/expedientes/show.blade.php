<x-app :titulo="$expediente->titulo.' '.$expediente->numero">
    @if (session('trasLlamada'))
        <div class="mb-6 rounded bg-white px-5 py-6 sm:px-8">
            <x-resumen-cliente :expediente="$expediente" tras-llamada />
        </div>
    @endif

    <x-volver :a="route('clientes.show', $expediente->cliente)" :texto="'Volver a '.$expediente->cliente->nombre" />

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

                <x-pasos :estado="$expediente->estado" class="w-full" />
            </header>

            <nav aria-label="Apartados del expediente" class="flex border-b border-linea px-2 sm:gap-1 sm:px-6">
                @foreach (['resumen' => ['Resumen', null], 'archivos' => ['Archivos', $documentos->count()], 'historial' => ['Historial', $anotaciones->count()]] as $clave => [$texto, $cuantos])
                    <a href="{{ route('expedientes.show', $expediente) }}{{ $clave === 'resumen' ? '' : '?ver='.$clave }}" @if ($ver === $clave) aria-current="page" @endif
                        class="-mb-px flex items-center gap-1.5 border-b-4 border-transparent px-2.5 py-3 sm:gap-2 sm:px-3 text-suave hover:text-tinta focus-visible:outline-3 focus-visible:outline-[#2b8fb0] aria-[current=page]:border-(--carpeta) aria-[current=page]:font-bold aria-[current=page]:text-hondo">{{ $texto }}
                        @if ($cuantos)<span class="rounded-full bg-fondo px-2 text-sm font-semibold text-tinta">{{ $cuantos }}</span>@endif
                    </a>
                @endforeach
            </nav>
            {{-- En las tres pestañas: lo urgente no se queda detrás de una. --}}
            <x-sin-revisar :documentos="$sinRevisar" class="border-b border-linea" />

            @if ($ver === 'archivos')
                <div class="px-5 py-7 sm:px-8">
                    <section class="relative">
                        <h2 class="border-b border-linea pt-1 pb-3 text-xl font-bold">Archivos</h2>
                        <x-anadir texto="Subir archivo" :campos="['archivo', 'categoria', 'nombre']">
                            <x-subir-archivo :accion="route('expedientes.archivos', $expediente)" />
                        </x-anadir>
                        @if ($documentos->isEmpty())
                            <p class="mt-3 text-suave">Este expediente todavía no tiene archivos.</p>
                        @else
                            <x-documentos :documentos="$documentos" />
                        @endif
                    </section>
                </div>
            @elseif ($ver === 'historial')
                <div class="px-5 py-7 sm:px-8">
                    <section class="relative">
                        <h2 class="border-b border-linea pt-1 pb-3 text-xl font-bold">Historial</h2>
                        <x-anadir texto="Añadir nota" :campos="['texto']">
                            <form method="POST" action="{{ route('expedientes.anotaciones', $expediente) }}" class="space-y-3">
                                @csrf
                                <x-campo nombre="texto" texto="Nueva nota" filas="3" maxlength="5000" obligatorio />
                                <label class="flex items-center gap-2">
                                    <input type="checkbox" name="para_cliente" value="1" @checked(old('para_cliente'))>
                                    Se le puede contar al cliente
                                </label>
                                <button type="submit" class="boton" data-espera="Guardando…">Guardar nota</button>
                            </form>
                        </x-anadir>
                        @if ($anotaciones->isEmpty())
                            <p class="mt-3 text-suave">Todavía no hay nada apuntado.</p>
                        @else
                            <x-historial :anotaciones="$anotaciones" />
                        @endif
                    </section>
                </div>
            @else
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

                    <section class="relative mt-10">
                        <h2 class="border-b border-linea pt-1 pb-3 text-xl font-bold">Vence pronto</h2>
                        <x-anadir texto="Apuntar pendiente" :campos="['tipo', 'pendiente', 'fecha', 'hora']">
                            <x-nuevo-pendiente :accion="route('expedientes.pendientes', $expediente)" />
                        </x-anadir>
                        @if ($expediente->faltaElJuicio())
                            <p class="mt-3 rounded-md bg-[#fdf3d7] px-4 py-3"><strong>Ojo:</strong> pone «Con fecha de juicio», pero falta apuntar el día. Hazlo en «Apuntar pendiente», para que el cliente también lo vea.</p>
                        @endif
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


                </div>

                <div class="flex flex-col">
                    <x-solo-para-ti :texto="$expediente->notas_internas" />

                    <div class="flex-1 bg-[#f2f6f7] px-5 py-7 sm:px-7">
                        <dl class="space-y-3">
                            @foreach (['Juzgado o tribunal' => $expediente->organo, 'Número de autos' => $expediente->autos, 'Responsable' => $expediente->responsable?->name] as $dato => $valor)
                                @if ($valor)
                                    <div><dt class="text-suave">{{ $dato }}</dt><dd>{{ $valor }}</dd></div>
                                @endif
                            @endforeach
                        </dl>
                        @unless (session('trasLlamada'))
                            <div class="mt-8">
                                <x-resumen-cliente :expediente="$expediente" />
                            </div>
                        @endunless
                    </div>
                </div>
            </div>
            @endif
        </article>
    </div>
</x-app>
