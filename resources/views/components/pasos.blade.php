@props(['estado'])
{{-- El recorrido del asunto, con el paso actual resaltado. --}}
<ol {{ $attributes->class('flex flex-wrap gap-x-1.5 gap-y-1 sm:gap-x-3') }} aria-label="Estado del expediente">
    @foreach (App\Enums\EstadoExpediente::cases() as $paso)
        <li @if ($paso === $estado) aria-current="step" @endif
            @class([
                'flex flex-1 items-center gap-3 border-t-4 sm:flex-none sm:border-0',
                'border-petroleo' => $paso->posicion() <= $estado->posicion(),
                'border-linea' => $paso->posicion() > $estado->posicion(),
                'font-bold text-petroleo' => $paso === $estado,
                'text-suave' => $paso->posicion() > $estado->posicion(),
            ])>
            <span class="sr-only sm:not-sr-only">{{ $paso->etiqueta() }}</span>
            @unless ($loop->last)
                <span aria-hidden="true" class="hidden w-4 border-t-2 sm:block border-linea"></span>
            @endunless
        </li>
    @endforeach
    {{-- En el móvil no caben los cinco nombres: una barra y el paso actual. --}}
    <li aria-hidden="true" class="w-full sm:hidden"><strong class="text-petroleo">{{ $estado->etiqueta() }}</strong> <span class="text-suave">(paso {{ $estado->posicion() + 1 }} de {{ count(App\Enums\EstadoExpediente::cases()) }})</span></li>
</ol>
