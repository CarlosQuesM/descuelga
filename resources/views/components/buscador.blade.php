@props(['accion', 'q' => '', 'texto', 'ejemplo', 'enVivo' => false])
{{-- «en-vivo» enseña los resultados mientras se escribe. Sin JavaScript funciona igual, pulsando Buscar. --}}
<form method="GET" action="{{ $accion }}" role="search" class="flex flex-wrap gap-2" @if ($enVivo) data-en-vivo @endif>
    <input type="search" name="q" value="{{ $q }}" aria-label="{{ $texto }}" placeholder="{{ $ejemplo }}" class="campo mt-0! min-w-0 flex-1 basis-60" @if ($enVivo) autocomplete="off" autofocus @endif>
    {{ $slot }}
    <button type="submit" class="boton-claro">Buscar</button>
</form>
@if ($enVivo)
    <div data-resultados aria-live="polite" class="text-base text-tinta"></div>
@endif
