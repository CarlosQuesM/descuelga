{{-- El icono del asistente y su ventana. Sin JavaScript, el icono lleva a la misma conversación en una página. --}}
<a href="{{ route('asistente.show') }}" data-abrir-asistente title="Asistente" aria-label="Abrir el asistente"
    class="absolute top-2 right-20 z-20 grid size-11 place-items-center rounded-full text-white hover:bg-petroleo focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-[#2b8fb0] sm:fixed sm:top-auto sm:right-6 sm:bottom-6 sm:size-14 sm:bg-petroleo sm:shadow-lg sm:hover:bg-hondo">
    <svg viewBox="0 0 24 24" class="w-7 fill-current" aria-hidden="true"><path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-8l-5 4v-4H4a2 2 0 0 1-2-2V5c0-1.1.9-2 2-2zm3.5 6a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3zm4.5 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3zm4.5 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3z" /></svg>
</a>

<section data-asistente role="dialog" aria-label="Asistente" hidden
    class="fixed inset-0 z-30 flex flex-col bg-white hidden:hidden sm:inset-auto sm:right-6 sm:bottom-6 sm:h-[min(40rem,calc(100vh-3rem))] sm:w-[25rem] sm:rounded-lg sm:border sm:border-linea sm:shadow-2xl">
    <header class="flex items-center gap-3 bg-hondo px-4 py-3 text-white sm:rounded-t-lg">
        <h2 class="flex-1 text-lg font-bold">Asistente</h2>
        <form method="POST" action="{{ route('asistente.destroy') }}" data-empezar>
            @csrf
            @method('DELETE')
            <button type="submit" class="cursor-pointer rounded-md px-2 py-1 underline underline-offset-3 hover:bg-petroleo focus-visible:outline-3 focus-visible:outline-white">Empezar de nuevo</button>
        </form>
        <button type="button" data-cerrar aria-label="Cerrar el asistente" class="grid size-10 cursor-pointer place-items-center rounded-md hover:bg-petroleo focus-visible:outline-3 focus-visible:outline-white">
            <svg viewBox="0 0 24 24" class="w-6 stroke-current stroke-2" fill="none" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
        </button>
    </header>
    <div data-mensajes aria-live="polite" class="min-h-0 flex-1 overflow-y-auto px-4 pb-4"></div>
    @include('asistente.escribir')
</section>
