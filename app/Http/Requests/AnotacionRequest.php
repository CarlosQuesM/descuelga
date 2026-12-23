<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnotacionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'texto' => ['required', 'string', 'max:5000'],
            'para_cliente' => ['boolean'],
        ];
    }
}
