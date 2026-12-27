{{-- La misma conversación en una página entera, para quien no tenga JavaScript. --}}
<x-app titulo="Asistente">
    <h1 class="text-3xl font-bold text-hondo">Asistente</h1>
    <div class="mt-5 max-w-2xl rounded bg-white">
        <div class="px-5 pb-5">@include('asistente.mensajes')</div>
        @include('asistente.escribir')
    </div>
</x-app>
