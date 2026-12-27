<x-app titulo="Inicio">
    <h1 class="text-4xl font-bold text-hondo sm:text-5xl">¿Quién llama?</h1>
    <div class="mt-5 text-lg">
        <x-buscador :accion="route('clientes.index')" texto="Buscar un cliente" ejemplo="Nombre, teléfono o NIF" en-vivo />
    </div>
    <p class="mt-3 text-suave">Escribe dos o tres letras. Con Intro descuelgas al primero de la lista.</p>

    @if ($sinRevisar->isNotEmpty())
        <section class="mt-12">
            <h2 class="text-2xl font-bold">Sin revisar</h2>
            <p class="text-suave">Notificaciones que nadie ha mirado todavía. Pueden llevar un plazo.</p>
            <div class="mt-4 space-y-2">
                <x-sin-revisar :documentos="$sinRevisar" con-cliente class="rounded-md" />
            </div>
        </section>
    @endif

    <section class="mt-12">
        <h2 class="text-2xl font-bold">Vence pronto</h2>
        <p class="text-suave">Lo atrasado y lo de los próximos 7 días, de todos los clientes.</p>
        @if ($vencePronto->isEmpty())
            <p class="mt-4">No vence nada en los próximos 7 días.</p>
        @else
            <div class="mt-4 rounded-md bg-white px-4">
                <x-pendientes :pendientes="$vencePronto" con-expediente />
            </div>
        @endif
    </section>

    <div class="mt-12 mb-4 flex flex-wrap items-end justify-between gap-3">
        <h2 class="text-2xl font-bold">Últimos expedientes</h2>
        <a href="{{ route('clientes.create') }}" class="boton-claro">Nuevo cliente</a>
    </div>
    @if ($expedientes->isEmpty())
        <p class="text-suave">Todavía no hay expedientes. Crea un cliente y ábrele el primero desde su ficha.</p>
    @else
        <x-expedientes :expedientes="$expedientes" />
    @endif
</x-app>
