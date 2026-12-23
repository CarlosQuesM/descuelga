<x-pagina titulo="Inicio">
    <header class="border-b border-slate-300 bg-white">
        <div class="mx-auto flex max-w-4xl items-center justify-between gap-4 px-4 py-3">
            <span class="font-semibold text-petroleo">{{ config('app.name') }}</span>
            <form method="POST" action="{{ route('salir') }}">
                @csrf
                <button type="submit" class="cursor-pointer rounded-md px-3 py-2 text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-petroleo">Salir</button>
            </form>
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-10">
        <h1 class="text-2xl font-semibold">Hola, {{ auth()->user()->name }}</h1>
        <p class="mt-2 text-slate-600">La base ya funciona. Aquí irá el buscador «¿Quién llama?».</p>
    </main>
</x-pagina>
