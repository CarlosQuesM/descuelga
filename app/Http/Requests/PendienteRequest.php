<?php

namespace App\Http\Requests;

use App\Enums\TipoPendiente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PendienteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoPendiente::class)],
            'pendiente' => ['required', 'string', 'max:500'],
            'fecha' => ['nullable', 'required_unless:tipo,pedir', 'required_with:hora', 'date_format:Y-m-d'],
            'hora' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function attributes(): array
    {
        return ['tipo' => 'el tipo de pendiente'];
    }
}
