@props(['texto', 'campos'])
{{-- Un formulario que se abre al pulsarlo, arriba a la derecha de su apartado. Si hay un error dentro, sale ya abierto. --}}
<details{{ $errors->hasAny($campos) ? ' open' : '' }}>
    <summary class="boton-claro absolute top-0 right-0 list-none px-3 py-1 [&::-webkit-details-marker]:hidden">{{ $texto }}</summary>
    <div class="my-3 rounded-md bg-[#f2f6f7] px-5 py-5">{{ $slot }}</div>
</details>
