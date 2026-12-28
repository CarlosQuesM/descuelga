<x-pagina titulo="Entrar">
    <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-4 py-10">
        <div class="flex items-center gap-3">
            <x-marca class="size-12" />
            <h1 class="text-4xl font-bold text-hondo">{{ config('app.name') }}</h1>
        </div>
        <p class="mt-3 text-lg">Quién llama, en qué punto está su asunto y qué puedes contarle.</p>

        {{-- Un cajón de carpetillas, con los colores de las jurisdicciones. --}}
        <div class="mt-8">
            <div aria-hidden="true" class="flex gap-1 px-4">
                @foreach (App\Enums\Jurisdiccion::cases() as $jurisdiccion)
                    <span class="h-4 flex-1 rounded-t-md" style="background: {{ $jurisdiccion->color() }}"></span>
                @endforeach
            </div>
            <form method="POST" action="{{ route('entrar') }}" class="space-y-5 rounded-md border-t-6 border-petroleo bg-white px-5 py-7 sm:px-8">
                @csrf
                <x-campo nombre="email" texto="Correo electrónico" tipo="email" obligatorio autofocus autocomplete="username" />
                <x-campo nombre="password" texto="Contraseña" tipo="password" obligatorio autocomplete="current-password" />
                <button type="submit" class="boton w-full text-lg" data-espera="Entrando…">Entrar</button>
            </form>
        </div>
    </main>
</x-pagina>
