@php($titulo = $cliente->exists ? 'Editar cliente' : 'Nuevo cliente')
<x-app :titulo="$titulo">
    <div class="mx-auto max-w-3xl">
        <x-volver :a="$cliente->exists ? route('clientes.show', $cliente) : route('clientes.index')" :texto="$cliente->exists ? 'Volver a '.$cliente->nombre : 'Volver a clientes'" />
        <h1 class="text-3xl font-bold text-hondo">{{ $titulo }}</h1>

        <form method="POST" action="{{ $cliente->exists ? route('clientes.update', $cliente) : route('clientes.store') }}" class="mt-6 space-y-5 rounded-md bg-white p-5 sm:p-8">
            @csrf
            @if ($cliente->exists)
                @method('PUT')
            @endif

            <x-campo nombre="nombre" texto="Nombre completo o razón social" :valor="$cliente->nombre ?? ''" maxlength="150" obligatorio :autofocus="! $cliente->exists" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-campo nombre="tipo" texto="Tipo de cliente" :opciones="App\Enums\TipoCliente::cases()" :valor="($cliente->tipo ?? App\Enums\TipoCliente::Persona)->value" obligatorio />
                <x-campo nombre="nif" texto="NIF" :valor="$cliente->nif ?? ''" maxlength="20" />
                <x-campo nombre="telefono" texto="Teléfono" tipo="tel" :valor="$cliente->telefono ?? ''" maxlength="30" />
                <x-campo nombre="correo" texto="Correo electrónico" tipo="email" :valor="$cliente->correo ?? ''" maxlength="150" />
            </div>
            <x-campo nombre="direccion" texto="Dirección" :valor="$cliente->direccion ?? ''" maxlength="200" />
            <x-campo nombre="notas" texto="Notas" ayuda="Solo se ven en el despacho." :valor="$cliente->notas ?? ''" filas="4" maxlength="5000" />

            <div class="flex flex-wrap items-center gap-4 pt-2">
                <button type="submit" class="boton" data-espera="Guardando…">Guardar cliente</button>
                <a href="{{ $cliente->exists ? route('clientes.show', $cliente) : route('clientes.index') }}" class="enlace">Cancelar</a>
            </div>
        </form>

        @if ($cliente->exists)
            {{-- Fuera del formulario y discreto: es para lo creado por error. --}}
            <section class="mt-6 text-suave">
                @if ($motivo = $cliente->motivoParaNoEliminar())
                    <p>{{ $motivo }}</p>
                @else
                    <form method="POST" action="{{ route('clientes.destroy', $cliente) }}" data-confirmar="¿Eliminar a «{{ $cliente->nombre }}»? No se puede deshacer.">
                        @csrf
                        @method('DELETE')
                        <p>No tiene expedientes ni archivos.
                            <button type="submit" class="cursor-pointer rounded px-1 py-1 text-suave underline underline-offset-3 hover:text-red-800 focus-visible:outline-3 focus-visible:outline-[#2b8fb0]">Eliminar cliente</button>
                        </p>
                    </form>
                @endif
            </section>
        @endif
    </div>
</x-app>
