{{-- La ventana del asistente. El icono que la abre está en la cabecera: «icono-asistente». --}}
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
