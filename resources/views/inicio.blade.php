<x-app titulo="Inicio">
    <x-slot:portada>
        <div class="bg-hondo text-white">
            <div class="mx-auto max-w-6xl px-4 pt-5 pb-8 sm:px-6 sm:pt-7 sm:pb-10">
                <h1 class="text-4xl font-bold sm:text-5xl">¿Quién llama?</h1>
                <div class="mt-5 text-xl">
                    <x-buscador :accion="route('clientes.index')" texto="Buscar un cliente" ejemplo="Nombre, teléfono o NIF" en-vivo />
                </div>
                <p class="mt-3 flex flex-wrap justify-between gap-x-8 gap-y-1 text-[#c5d8de]">
                    <span>Escribe dos o tres letras. Con Intro descuelgas al primero de la lista.</span>
                    <a href="{{ route('clientes.create') }}" class="rounded font-semibold text-white underline underline-offset-3 focus-visible:outline-3 focus-visible:outline-white">Nuevo cliente</a>
                </p>
            </div>
        </div>
    </x-slot>

    <div class="grid items-start gap-x-10 gap-y-10 lg:grid-cols-[1.55fr_1fr]">
        <div class="space-y-10">
            @if ($sinRevisar->isNotEmpty())
                <section>
                    <h2 class="flex items-center gap-2.5 text-2xl font-bold">Sin revisar <span class="cuenta">{{ $sinRevisar->count() }}</span></h2>
                    <p class="text-suave">Notificaciones que nadie ha mirado todavía. Pueden llevar un plazo.</p>
                    <div class="mt-3 space-y-2">
                        <x-sin-revisar :documentos="$sinRevisar" con-cliente class="rounded-md sm:px-5!" />
                    </div>
                </section>
            @endif

            <section>
                <h2 class="flex items-center gap-2.5 text-2xl font-bold">Vence pronto @if ($vencePronto->isNotEmpty())<span class="cuenta">{{ $vencePronto->count() }}</span>@endif</h2>
                <p class="text-suave">Lo atrasado y lo de los próximos 7 días, de todos los clientes.</p>
                @if ($vencePronto->isEmpty())
                    <p class="mt-3 rounded-md bg-white px-5 py-4">No vence nada en los próximos 7 días.</p>
                @else
                    <div class="mt-3 rounded-md bg-white px-5">
                        <x-pendientes :pendientes="$vencePronto" con-expediente />
                    </div>
                @endif
            </section>
        </div>

        <section>
            <h2 class="text-2xl font-bold">Últimos expedientes</h2>
            @if ($expedientes->isEmpty())
                <p class="text-suave">Todavía no hay expedientes. Crea un cliente y ábrele el primero desde su ficha.</p>
            @else
                <p class="text-suave">Con los cambios más recientes.</p>
                <div class="mt-3"><x-expedientes :expedientes="$expedientes" estrecho /></div>
            @endif
        </section>
    </div>
</x-app>
