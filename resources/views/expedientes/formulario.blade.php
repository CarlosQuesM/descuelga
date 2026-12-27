@php($titulo = $expediente->exists ? 'Editar expediente '.$expediente->numero : 'Abrir expediente')
<x-app :titulo="$titulo">
    <div class="mx-auto max-w-3xl">
        <x-volver :a="$expediente->exists ? route('expedientes.show', $expediente) : route('clientes.show', $cliente)" :texto="$expediente->exists ? 'Volver al expediente' : 'Volver a '.$cliente->nombre" />
        <h1 class="text-3xl font-bold text-hondo">{{ $titulo }}</h1>
        <p class="mt-1 text-lg text-suave">Cliente: <a href="{{ route('clientes.show', $cliente) }}" class="enlace">{{ $cliente->nombre }}</a></p>

        <form method="POST" action="{{ $expediente->exists ? route('expedientes.update', $expediente) : route('expedientes.store', $cliente) }}" class="mt-6 space-y-5 rounded-md bg-white p-5 sm:p-8">
            @csrf
            @if ($expediente->exists)
                @method('PUT')
            @endif

            <x-campo nombre="titulo" texto="Asunto" ayuda="Corto y fácil de reconocer: «Despido», «Devolución de la fianza»." :valor="$expediente->titulo ?? ''" maxlength="150" obligatorio :autofocus="! $expediente->exists" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-campo nombre="jurisdiccion" texto="Jurisdicción" :opciones="App\Enums\Jurisdiccion::cases()" :valor="$expediente->jurisdiccion?->value ?? ''" obligatorio />
                <x-campo nombre="estado" texto="Estado" :opciones="App\Enums\EstadoExpediente::cases()" :valor="$expediente->estado->value" obligatorio />
                <x-campo nombre="contrario" texto="Parte contraria" :valor="$expediente->contrario ?? ''" maxlength="150" />
                <x-campo nombre="autos" texto="Número de autos" :valor="$expediente->autos ?? ''" maxlength="50" />
            </div>
            <x-campo nombre="organo" texto="Juzgado o tribunal" :valor="$expediente->organo ?? ''" maxlength="150" />
            <x-campo nombre="punto" texto="Puedes contarle" ayuda="En qué punto está, con las palabras que usarías por teléfono." :valor="$expediente->punto ?? ''" filas="3" maxlength="2000" />
            <x-campo nombre="notas_internas" texto="Solo para ti" ayuda="Lo que hay que saber y no hay que decir en la llamada." :valor="$expediente->notas_internas ?? ''" filas="3" maxlength="5000" />

            <div class="flex flex-wrap items-center gap-4 pt-2">
                <button type="submit" class="boton" data-espera="Guardando…">{{ $expediente->exists ? 'Guardar cambios' : 'Abrir expediente' }}</button>
                <a href="{{ $expediente->exists ? route('expedientes.show', $expediente) : route('clientes.show', $cliente) }}" class="enlace">Cancelar</a>
            </div>
        </form>
    </div>
</x-app>
