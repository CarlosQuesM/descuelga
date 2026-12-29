@props(['titulo'])
{{-- Lo que se ve si algo no va bien. No usa la sesión ni la base de datos, que pueden ser lo que falla. --}}
<x-pagina :titulo="$titulo">
    <main class="mx-auto max-w-xl px-5 py-16 text-center">
        <h1 class="text-2xl font-bold text-hondo">{{ $titulo }}</h1>
        <p class="mt-3 text-lg">{{ $slot }}</p>
        <a href="/" class="boton mt-6 inline-block">Ir al inicio</a>
    </main>
</x-pagina>
