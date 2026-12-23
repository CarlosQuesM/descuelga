<x-pagina titulo="Entrar">
    <main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center px-4 py-10">
        <h1 class="text-3xl font-semibold text-petroleo">{{ config('app.name') }}</h1>
        <p class="mt-1 text-slate-600">Entra para ver los asuntos del despacho.</p>

        <form method="POST" action="{{ route('entrar') }}" class="mt-8 space-y-5">
            @csrf

            <div>
                <label for="email" class="block font-medium">Correo electrónico</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    @error('email') aria-invalid="true" aria-describedby="error-email" @enderror
                    class="mt-1 w-full rounded-md border border-slate-400 bg-white px-3 py-2.5 focus:outline-2 focus:outline-offset-1 focus:outline-petroleo">
                @error('email')
                    <p id="error-email" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block font-medium">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    @error('password') aria-invalid="true" aria-describedby="error-password" @enderror
                    class="mt-1 w-full rounded-md border border-slate-400 bg-white px-3 py-2.5 focus:outline-2 focus:outline-offset-1 focus:outline-petroleo">
                @error('password')
                    <p id="error-password" class="mt-1 text-sm text-red-700">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                class="w-full cursor-pointer rounded-md bg-petroleo px-4 py-2.5 font-medium text-white hover:bg-petroleo-oscuro focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-petroleo">
                Entrar
            </button>
        </form>
    </main>
</x-pagina>
