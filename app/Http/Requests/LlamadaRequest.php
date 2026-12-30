<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LlamadaRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // El asunto tiene que ser de quien llama. Primero se mira que sea un número: PostgreSQL da error si se le pregunta por un texto.
            'expediente_id' => ['bail', 'required', 'integer', Rule::exists('expedientes', 'id')->where('cliente_id', $this->route('cliente')->id)],
            'texto' => ['nullable', 'string', 'max:5000'],
            'duracion' => ['nullable', 'integer', 'between:0,86400'],
            'promesa' => ['nullable', 'string', 'max:500'],
            'fecha' => ['bail', 'nullable', 'required_with:promesa', 'date_format:Y-m-d', Rule::when($this->filled('promesa'), 'after_or_equal:today')],
        ];
    }
}
