<x-app titulo="Corregir pendiente">
    <div class="mx-auto max-w-3xl">
        <x-volver :a="route('expedientes.show', $pendiente->expediente)" texto="Volver al expediente" />
        <h1 class="text-3xl font-bold text-hondo">Corregir pendiente</h1>
        <p class="mt-1 text-lg text-suave">{{ $pendiente->expediente->cliente->nombre }}: {{ $pendiente->expediente->titulo }}</p>

        <div class="mt-6 rounded-md bg-white p-5 sm:p-8">
            <x-nuevo-pendiente :accion="route('pendientes.update', $pendiente)" :pendiente="$pendiente" />
        </div>

        {{-- Fuera del formulario y discreto: es para lo apuntado por error. Lo que se ha cumplido se marca como hecho. --}}
        <form method="POST" action="{{ route('pendientes.destroy', $pendiente) }}" data-confirmar="¿Eliminar «{{ $pendiente->texto }}»? No se puede deshacer." class="mt-6 text-suave">
            @csrf
            @method('DELETE')
            <p>Si está apuntado por error:
                <button type="submit" class="cursor-pointer rounded px-1 py-1 text-suave underline underline-offset-3 hover:text-red-800 focus-visible:outline-3 focus-visible:outline-[#2b8fb0]">Eliminar pendiente</button>
            </p>
        </form>
    </div>
</x-app>
