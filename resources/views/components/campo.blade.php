@props(['nombre', 'texto', 'valor' => '', 'tipo' => 'text', 'ayuda' => null, 'filas' => null, 'opciones' => null, 'obligatorio' => false])
{{-- Etiqueta, campo, ayuda y error, siempre juntos y enlazados para los lectores de pantalla. --}}
@php
    $actual = old($nombre, $valor);
    $descrito = trim(($ayuda ? "ayuda-{$nombre} " : '').($errors->has($nombre) ? "error-{$nombre}" : ''));
    $comunes = $attributes->merge(['id' => $nombre, 'name' => $nombre, 'class' => 'campo', 'required' => $obligatorio])
        ->merge($descrito ? ['aria-describedby' => $descrito] : [])
        ->merge($errors->has($nombre) ? ['aria-invalid' => 'true'] : []);
@endphp
<div>
    <label for="{{ $nombre }}" class="font-semibold">{{ $texto }}</label>
    @if ($ayuda)
        <p id="ayuda-{{ $nombre }}" class="text-suave">{{ $ayuda }}</p>
    @endif

    @if ($opciones !== null)
        <select {{ $comunes }}>
            @if ($actual === '')
                <option value="">Elige una opción</option>
            @endif
            @foreach ($opciones as $opcion)
                <option value="{{ $opcion->value }}" @selected($actual === $opcion->value)>{{ $opcion->etiqueta() }}</option>
            @endforeach
        </select>
    @elseif ($filas)
        <textarea {{ $comunes }} rows="{{ $filas }}">{{ $actual }}</textarea>
    @else
        <input {{ $comunes }} type="{{ $tipo }}" value="{{ $actual }}">
    @endif

    @error($nombre)
        <p id="error-{{ $nombre }}" class="mt-1 font-semibold text-red-800">{{ $message }}</p>
    @enderror
</div>
