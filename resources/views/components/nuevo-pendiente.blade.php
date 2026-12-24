@props(['accion'])

<form method="POST" action="{{ $accion }}" class="space-y-4">
    @csrf
    <x-campo nombre="tipo" texto="Tipo" :opciones="App\Enums\TipoPendiente::cases()" obligatorio />
    <x-campo nombre="pendiente" texto="Qué hay que hacer" maxlength="500" obligatorio />
    <x-campo nombre="fecha" texto="Fecha" tipo="date" ayuda="Solo puede faltar en lo que hay que pedir al cliente." />
    <x-campo nombre="hora" texto="Hora, si la tiene" tipo="time" />
    <button type="submit" class="boton" data-espera="Guardando…">Guardar pendiente</button>
</form>
