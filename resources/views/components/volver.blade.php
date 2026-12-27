@props(['a', 'texto'])
{{-- Siempre dice adónde lleva: no depende de por dónde se haya entrado. --}}
<p class="mb-4"><a href="{{ $a }}" class="enlace font-semibold"><span aria-hidden="true">←</span> {{ $texto }}</a></p>
