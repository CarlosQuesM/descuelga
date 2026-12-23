<?php

namespace App\Http\Requests;

use App\Enums\EstadoExpediente;
use App\Enums\Jurisdiccion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpedienteRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:150'],
            'jurisdiccion' => ['required', Rule::enum(Jurisdiccion::class)],
            'estado' => ['required', Rule::enum(EstadoExpediente::class)],
            'punto' => ['nullable', 'string', 'max:2000'],
            'organo' => ['nullable', 'string', 'max:150'],
            'autos' => ['nullable', 'string', 'max:50'],
            'contrario' => ['nullable', 'string', 'max:150'],
            'notas_internas' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
