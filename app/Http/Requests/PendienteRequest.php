<?php

namespace App\Http\Requests;

use App\Enums\TipoPendiente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PendienteRequest extends FormRequest
{
    public function rules(): array
    {
        // Al corregir uno atrasado se puede dejar su fecha: lo que no vale es poner una nueva que ya ha pasado.
        $esLaSuya = $this->input('fecha') === $this->route('pendiente')?->fecha?->toDateString();

        return [
            'tipo' => ['required', Rule::enum(TipoPendiente::class)],
            'pendiente' => ['required', 'string', 'max:500'],
            'fecha' => ['bail', 'nullable', 'required_unless:tipo,pedir', 'required_with:hora', 'date_format:Y-m-d', Rule::when(! $esLaSuya, 'after_or_equal:today')],
            'hora' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function attributes(): array
    {
        return ['tipo' => 'el tipo de pendiente'];
    }
}
