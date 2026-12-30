@props(['accion', 'pendiente' => null])
{{-- Para apuntar uno y también para corregirlo. --}}

<form method="POST" action="{{ $accion }}" class="space-y-4">
    @csrf
    @if ($pendiente)
        @method('PUT')
    @endif
    <x-campo nombre="tipo" texto="Tipo" :opciones="App\Enums\TipoPendiente::cases()" :valor="$pendiente?->tipo->value ?? ''" obligatorio />
    <x-campo nombre="pendiente" texto="Qué hay que hacer" :valor="$pendiente?->texto ?? ''" maxlength="500" obligatorio />
    <x-campo nombre="fecha" texto="Fecha" tipo="date" :valor="$pendiente?->fecha?->toDateString() ?? ''" ayuda="Solo puede faltar en lo que hay que pedir al cliente." />
    <x-campo nombre="hora" texto="Hora, si la tiene" tipo="time" :valor="substr($pendiente?->hora ?? '', 0, 5)" />
    <button type="submit" class="boton" data-espera="Guardando…">{{ $pendiente ? 'Guardar cambios' : 'Guardar pendiente' }}</button>
</form>
