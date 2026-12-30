{{--
    Abre el asistente. Sin JavaScript, lleva a la misma conversación en una página.
    Solo flota si queda sitio al lado del contenido (82rem). En una ventana más estrecha taparía botones: va en la cabecera.
--}}
<a href="{{ route('asistente.show') }}" data-abrir-asistente title="Asistente" aria-label="Abrir el asistente"
    class="grid size-11 shrink-0 place-items-center rounded-full text-white hover:bg-petroleo focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-[#2b8fb0] min-[82rem]:fixed min-[82rem]:right-6 min-[82rem]:bottom-6 min-[82rem]:z-20 min-[82rem]:size-14 min-[82rem]:bg-petroleo min-[82rem]:shadow-lg min-[82rem]:hover:bg-hondo">
    <svg viewBox="0 0 24 24" class="w-7 fill-current" aria-hidden="true"><path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-8l-5 4v-4H4a2 2 0 0 1-2-2V5c0-1.1.9-2 2-2zm3.5 6a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3zm4.5 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3zm4.5 0a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3z" /></svg>
</a>
