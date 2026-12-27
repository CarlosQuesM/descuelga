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
        <form method="POST" action="{{ route('documentos.confirmar', $documento) }}" class="rounded bg-white px-5 py-7 sm:px-8">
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
                        <x-cita :texto="$fecha['cita']" />
                        <div class="flex flex-wrap gap-3">
                            <label class="flex-1 basis-40 font-semibold">Fecha
                                <input type="date" name="fechas[{{ $i }}][fecha]" value="{{ old('fechas.'.$i.'.fecha', ($fecha['antes'] ? $dia->subDay() : $dia)->toDateString()) }}" class="campo font-normal">
                            </label>
                            <label class="flex-1 basis-32 font-semibold">Hora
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
                    {{-- Apuntar algo nuevo viene marcado; sustituir lo que ya hay escrito, no. --}}
                    <label class="mt-3 flex items-center gap-3 font-semibold">
                        <input type="checkbox" name="cambiar_punto" value="1" class="size-5 accent-petroleo" @checked($errors->any() ? old('cambiar_punto') : blank($documento->expediente->punto))>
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
                            <x-cita :texto="$cosa['cita']" />
                        </x-propuesta>
                    @endforeach
                </section>
            @endif

            @if ($lectura->fechas || $lectura->contar || $lectura->pedir)
                <button type="submit" class="boton mt-8 w-full text-lg" data-espera="Guardando…">Guardar lo marcado</button>
            @endif

            @if ($lectura->enviado)
                <details class="mt-9">
                    <summary class="enlace cursor-pointer">Lo que se ha enviado a la IA</summary>
                    <p class="mt-3 text-suave">Los datos personales se tapan antes de enviar el texto. Las marcas entre corchetes son esos datos.</p>
                    <p class="mt-3 rounded-md bg-[#f2f6f7] px-4 py-3 whitespace-pre-line">{{ $lectura->enviado }}</p>
                </details>
            @endif
        </form>

        <div class="lg:sticky lg:top-6">
            @if ($documento->estaSinRevisar())
                <form method="POST" action="{{ route('documentos.revisado', $documento) }}" class="mb-4">
                    @csrf
                    <input type="hidden" name="volver_a_la_ficha" value="1">
                    <button type="submit" class="boton-claro">No hay nada que apuntar</button>
                </form>
            @endif
            {{-- En el móvil no cabe al lado: se abre aparte. --}}
            <a href="{{ route('documentos.show', $documento) }}" target="_blank" class="enlace">Abrir el documento en otra pestaña</a>
            <iframe src="{{ route('documentos.show', $documento) }}#toolbar=0&navpanes=0&view=FitH" title="{{ $documento->nombre }}" loading="lazy" class="mt-3 hidden h-[80vh] w-full rounded border border-linea bg-white lg:block"></iframe>
        </div>
    </div>
</x-app>
