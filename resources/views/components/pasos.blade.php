@props(['estado'])
{{-- El recorrido del asunto, con el paso actual resaltado. --}}
<ol {{ $attributes->class('flex flex-wrap gap-x-3 gap-y-1') }} aria-label="Estado del expediente">
    @foreach (App\Enums\EstadoExpediente::cases() as $paso)
        <li @if ($paso === $estado) aria-current="step" @endif
            @class([
                'flex items-center gap-3',
                'font-bold text-petroleo' => $paso === $estado,
                'text-suave' => $paso->posicion() > $estado->posicion(),
            ])>
            {{ $paso->etiqueta() }}
            @unless ($loop->last)
                <span aria-hidden="true" class="w-4 border-t-2 border-linea"></span>
            @endunless
        </li>
    @endforeach
</ol>
