<x-app :titulo="$cliente->nombre">
    <x-volver :a="route('clientes.index')" texto="Volver a clientes" />
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-hondo">{{ $cliente->nombre }}</h1>
            <p class="mt-1 text-suave">{{ $cliente->tipo->etiqueta() }}@if ($cliente->nif), NIF {{ $cliente->nif }}@endif</p>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('clientes.edit', $cliente) }}" class="boton-claro">Editar ficha</a>
            @if ($expedientes->isNotEmpty())
                <x-descolgar :cliente="$cliente" con-texto />
            @endif
        </div>
    </div>

    <dl class="mt-5 flex flex-wrap gap-x-10 gap-y-3">
        @if ($cliente->telefono)
            <div><dt class="text-suave">Teléfono</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $cliente->telefono) }}" class="enlace text-lg font-semibold">{{ $cliente->telefono }}</a></dd></div>
        @endif
        @if ($cliente->correo)
            <div><dt class="text-suave">Correo</dt><dd><a href="mailto:{{ $cliente->correo }}" class="enlace text-lg break-all">{{ $cliente->correo }}</a></dd></div>
        @endif
        @if ($cliente->direccion)
            <div><dt class="text-suave">Dirección</dt><dd class="text-lg">{{ $cliente->direccion }}</dd></div>
        @endif
    </dl>
    @if ($cliente->notas)
        <p class="mt-5 max-w-3xl border-l-4 border-linea pl-4 whitespace-pre-line">{{ $cliente->notas }}</p>
    @endif

    <section class="mt-10">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-bold">Expedientes</h2>
            <a href="{{ route('expedientes.create', $cliente) }}" class="boton-claro">Abrir expediente</a>
        </div>
        @if ($expedientes->isEmpty())
            <p class="text-suave">Este cliente todavía no tiene expedientes.</p>
        @else
            <x-expedientes :expedientes="$expedientes" :con-cliente="false" />
        @endif
    </section>

    <section class="mt-12 grid gap-8 lg:grid-cols-[1fr_340px]">
        <div>
            <h2 class="text-2xl font-bold">Archivos</h2>
            @if ($documentos->isEmpty())
                <p class="mt-3 text-suave">Todavía no hay archivos. Sube aquí los que no sean de un asunto concreto, como el DNI.</p>
            @else
                <x-documentos :documentos="$documentos" con-expediente />
            @endif
        </div>
        <div class="self-start rounded-md bg-white p-5">
            <h3 class="mb-3 text-xl font-bold">Subir un archivo</h3>
            <x-subir-archivo :accion="route('clientes.archivos', $cliente)" />
        </div>
    </section>
</x-app>
