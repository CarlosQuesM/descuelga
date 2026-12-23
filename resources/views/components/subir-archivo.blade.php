@props(['accion'])
<form method="POST" action="{{ $accion }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    <x-campo nombre="archivo" texto="Archivo" tipo="file" ayuda="PDF, foto o Word, de hasta 4 MB." obligatorio
        accept=".pdf,.jpg,.jpeg,.png,.docx" data-maximo-kb="{{ App\Http\Requests\DocumentoRequest::MAXIMO_KB }}" />
    <x-campo nombre="categoria" texto="Qué es" :opciones="App\Enums\CategoriaDocumento::cases()" obligatorio />
    <x-campo nombre="nombre" texto="Nombre" ayuda="Si lo dejas vacío, se usa el del archivo." maxlength="150" />
    <button type="submit" class="boton" data-espera="Guardando…">Guardar archivo</button>
</form>
