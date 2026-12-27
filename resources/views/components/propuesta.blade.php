@props(['nombre', 'clave', 'texto', 'apuntado' => false])
{{-- Un dato que propone la lectura: se marca, se corrige y se guarda. --}}
<article class="border-b border-linea py-4">
    <div class="flex items-center gap-3">
        <input type="checkbox" name="{{ $nombre }}[guardar]" value="1" aria-label="Guardar {{ $texto }}" class="size-5 shrink-0 accent-petroleo"
            @checked($errors->any() ? old($clave.'.guardar') : ! $apuntado)>
        <input type="text" name="{{ $nombre }}[texto]" value="{{ old($clave.'.texto', $texto) }}" maxlength="500" aria-label="Qué apuntar" class="campo mt-0 font-semibold">
    </div>
    <div class="mt-2 pl-8">
        @if ($apuntado)
            <p class="font-semibold">Ya está apuntado</p>
        @endif
        {{ $slot }}
    </div>
</article>
