<form method="POST" action="{{ route('asistente.store') }}" data-escribir class="flex gap-2 border-t border-linea p-3">
    @csrf
    <input type="text" name="mensaje" maxlength="300" autocomplete="off" aria-label="Escribe al asistente" placeholder="Un cliente o una pregunta" class="campo mt-0 min-w-0 flex-1">
    <button type="submit" class="boton">Enviar</button>
</form>
