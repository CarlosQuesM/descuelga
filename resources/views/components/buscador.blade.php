@props(['accion', 'q' => '', 'texto', 'ejemplo'])
<form method="GET" action="{{ $accion }}" role="search" class="flex flex-wrap gap-2">
    <input type="search" name="q" value="{{ $q }}" aria-label="{{ $texto }}" placeholder="{{ $ejemplo }}" class="campo mt-0! min-w-0 flex-1 basis-60">
    {{ $slot }}
    <button type="submit" class="boton">Buscar</button>
</form>
