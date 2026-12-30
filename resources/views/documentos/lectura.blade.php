<x-app :titulo="'Lectura de '.$documento->nombre">
    <x-volver :a="route('expedientes.show', $documento->expediente)" texto="Volver al expediente" />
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
        Compruébala con el documento: todavía no se ha guardado nada. Corrige lo que haga falta y guarda solo lo que esté bien.
    </p>
    @foreach ($lectura->avisos as $aviso)
        <p class="mt-3 rounded-md bg-[#fbe9e4] px-4 py-3">{{ $aviso }}</p>
    @endforeach

    @if ($errors->any())
        <div role="alert" class="mt-3 rounded-md bg-[#fbe9e4] px-4 py-3 font-semibold text-red-800">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('documentos.confirmar', $documento) }}" class="min-w-0 rounded bg-white px-5 py-7 sm:px-8">
            @csrf
            @if ($lectura->resumen)
                <section class="mb-9">
                    <h2 class="text-xl font-bold text-petroleo">Qué dice</h2>
                    <p class="mt-2 text-lg">{{ $lectura->resumen }}</p>
                </section>
            @endif

            <section>
                <h2 class="border-b border-linea pb-2 text-xl font-bold">Fechas</h2>
                @forelse ($lectura->fechas as $i => $fecha)
                    @php
                        $dia = Illuminate\Support\Carbon::parse($fecha['fecha']);
                        $apuntado = $apuntados->contains(fn ($pendiente) => $pendiente->cita === $fecha['cita'] && $pendiente->tipo->value === $fecha['tipo']);
                    @endphp
                    <x-propuesta :nombre="'fechas['.$i.']'" :clave="'fechas.'.$i" :texto="$fecha['texto']" :apuntado="$apuntado">
                        <p class="text-lg">
                            {{ App\Enums\TipoPendiente::from($fecha['tipo'])->etiqueta() }}:
                            <strong>{{ $fecha['antes'] ? 'antes del ' : '' }}{{ $dia->translatedFormat('l j \d\e F \d\e Y') }}@if ($fecha['hora']), a las {{ $fecha['hora'] }}@endif</strong>
                        </p>
                        @if ($fecha['antes'])
                            <p class="font-semibold text-red-800">Ojo: ese día ya es tarde. Te propongo el anterior.</p>
                        @endif
                        <x-cita :texto="$fecha['cita']" :pagina="$lectura->paginas[$fecha['cita']] ?? null" :abrir="$documento" />
                        <div class="flex gap-3">
                            <label class="min-w-0 flex-[1.4] font-semibold">Fecha
                                <input type="date" name="fechas[{{ $i }}][fecha]" value="{{ old('fechas.'.$i.'.fecha', ($fecha['antes'] ? $dia->subDay() : $dia)->toDateString()) }}" class="campo font-normal">
                            </label>
                            <label class="min-w-0 flex-1 font-semibold">Hora
                                <input type="time" name="fechas[{{ $i }}][hora]" value="{{ old('fechas.'.$i.'.hora', $fecha['hora']) }}" class="campo font-normal">
                            </label>
                        </div>
                    </x-propuesta>
                @empty
                    <p class="mt-3 text-suave">No se ha encontrado ninguna fecha pendiente.</p>
                @endforelse
                @if (in_array('vista', array_column($lectura->fechas, 'tipo')) && $documento->expediente->estado->posicion() < App\Enums\EstadoExpediente::Senalado->posicion())
                    <label class="mt-4 flex items-center gap-3 font-semibold">
                        <input type="checkbox" name="cambiar_estado" value="1" class="size-5 shrink-0 accent-petroleo" @checked($errors->any() ? old('cambiar_estado') : true)>
                        Pasar el expediente a «Con fecha de juicio»
                    </label>
                @endif
            </section>

            @if ($lectura->contar)
                <section class="mt-9">
                    <h2 class="border-b border-linea pb-2 text-xl font-bold text-petroleo">Puedes contarle</h2>
                    @if ($documento->expediente->punto)
                        <p class="mt-3 text-suave">Ahora pone: «{{ $documento->expediente->punto }}»</p>
                    @endif
                    {{-- Una notificación nueva deja antiguo lo que se le contaba: viene marcado. Con un papel ya revisado, no. --}}
                    <label class="mt-3 flex items-center gap-3 font-semibold">
                        <input type="checkbox" name="cambiar_punto" value="1" class="size-5 accent-petroleo" @checked($errors->any() ? old('cambiar_punto') : blank($documento->expediente->punto) || $documento->estaSinRevisar())>
                        Cambiarlo por esto
                    </label>
                    <textarea name="contar" rows="6" maxlength="2000" aria-label="Lo que puedes contarle" class="campo text-lg">{{ old('contar', $lectura->contar) }}</textarea>
                </section>
            @endif

            @if ($lectura->pedir)
                <section class="mt-9">
                    <h2 class="border-b border-linea pb-2 text-xl font-bold">Pídele</h2>
                    @foreach ($lectura->pedir as $i => $cosa)
                        <x-propuesta :nombre="'pedir['.$i.']'" :clave="'pedir.'.$i" :texto="$cosa['texto']"
                            :apuntado="$apuntados->contains(fn ($pendiente) => $pendiente->cita === $cosa['cita'] && $pendiente->texto === $cosa['texto'])">
                            @if ($cosa['cita'] === ($lectura->pedir[$i - 1]['cita'] ?? null))
                                <p class="text-suave">Sale de la misma frase.</p>
                            @else
                                <x-cita :texto="$cosa['cita']" :pagina="$lectura->paginas[$cosa['cita']] ?? null" :abrir="$documento" />
                            @endif
                        </x-propuesta>
                    @endforeach
                </section>
            @endif

            @if ($lectura->fechas || $lectura->contar || $lectura->pedir)
                {{-- En el ordenador, siempre a la vista: la lista puede ser larga. --}}
                <div class="lg:sticky lg:bottom-0 lg:-mx-8 lg:border-t lg:border-linea lg:bg-white lg:px-8 lg:py-4">
                    <button type="submit" class="boton mt-8 w-full text-lg lg:mt-0" data-espera="Guardando…">Guardar lo marcado</button>
                </div>
            @endif

            @if ($lectura->enviado)
                <details class="mt-9">
                    <summary class="enlace cursor-pointer">Lo que se ha enviado a la IA</summary>
                    <p class="mt-3 text-suave">Los datos personales se tapan antes de enviar el texto. Las marcas entre corchetes son esos datos.</p>
                    <p class="mt-3 rounded-md bg-[#f2f6f7] px-4 py-3 whitespace-pre-line">{{ $lectura->enviado }}</p>
                </details>
            @endif
        </form>

        {{-- Ocupa el alto de la ventana y no se mueve: el documento siempre queda a la vista. --}}
        <div class="min-w-0 lg:sticky lg:top-6 lg:flex lg:h-[calc(100vh-3rem)] lg:flex-col">
            @if ($documento->estaSinRevisar())
                <form method="POST" action="{{ route('documentos.revisado', $documento) }}" class="mb-4">
                    @csrf
                    <input type="hidden" name="volver_a_la_ficha" value="1">
                    <button type="submit" class="boton-claro">No hay nada que apuntar</button>
                </form>
            @endif
            @if ($lectura->conIa)
                <section class="mb-4 rounded bg-white px-5 py-5 lg:max-h-[55%] lg:shrink-0 lg:overflow-y-auto">
                    <h2 class="text-xl font-bold text-petroleo">Pregunta al documento</h2>
                    <p class="text-suave">Responde solo con lo que pone, y te enseña la frase.</p>
                    <form method="POST" action="{{ route('documentos.preguntar', $documento) }}" data-preguntar>
                        @csrf
                        <div class="mt-3 flex gap-2">
                            <input type="text" name="pregunta" maxlength="300" required autocomplete="off" aria-label="Tu pregunta" placeholder="¿Qué pasa si no va?" class="campo mt-0 flex-1">
                            <button type="submit" class="boton-claro" data-espera="Buscando…">Preguntar</button>
                        </div>
                        {{-- Para no empezar en blanco. Desaparecen con la primera pregunta. --}}
                        @unless ($respuestas)
                            <div class="mt-3 flex flex-wrap gap-2" data-ejemplos>
                                @foreach (['¿Qué hay que hacer?', '¿Qué plazo hay?', '¿Se puede recurrir?'] as $ejemplo)
                                    <button type="submit" name="pregunta" value="{{ $ejemplo }}" formnovalidate class="boton-fila py-1 font-normal" data-espera="Buscando…">{{ $ejemplo }}</button>
                                @endforeach
                            </div>
                        @endunless
                    </form>
                    <p role="alert" class="mt-3 font-semibold text-red-800" data-problema>{{ $errors->pregunta->first() }}</p>
                    <div class="mt-4" aria-live="polite" data-respuestas>@include('documentos.respuestas')</div>
                </section>
            @endif
            {{-- En el móvil no cabe al lado: se abre aparte. --}}
            <a href="{{ route('documentos.show', $documento) }}" target="_blank" class="enlace">Abrir el documento en otra pestaña</a>
            <iframe src="{{ route('documentos.show', $documento) }}#toolbar=0&navpanes=0&view=FitH" name="documento" title="{{ $documento->nombre }}" loading="lazy" class="mt-3 hidden min-h-0 w-full flex-1 rounded border border-linea bg-white lg:block"></iframe>
        </div>
    </div>
</x-app>
