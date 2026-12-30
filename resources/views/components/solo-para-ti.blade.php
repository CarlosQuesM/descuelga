@props(['texto'])
<section class="bg-petroleo px-5 py-7 text-white sm:px-7">
    <h2 class="flex items-center gap-2 text-xl font-bold">
        <svg viewBox="0 0 24 24" class="w-5 fill-current" aria-hidden="true"><path d="M17 9V7A5 5 0 0 0 7 7v2H5v13h14V9zM9 7a3 3 0 0 1 6 0v2H9z" /></svg>
        Solo para ti
    </h2>
    <p class="mt-3 whitespace-pre-line">{{ $texto ?: 'No hay nada anotado.' }}</p>
    {{ $slot }}
</section>
