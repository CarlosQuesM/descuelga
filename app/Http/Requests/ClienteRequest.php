<?php

namespace App\Http\Requests;

use App\Enums\TipoCliente;
use App\Support\Texto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ClienteRequest extends FormRequest
{
    /**
     * El NIF se guarda siempre igual, "00000014Z", se escriba con guiones, espacios o minúsculas.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->nif)) {
            $this->merge(['nif' => Str::upper(Texto::compactar($this->nif)) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoCliente::class)],
            'nombre' => ['required', 'string', 'max:150'],
            'nif' => ['nullable', 'string', 'max:20', Rule::unique('clientes')->ignore($this->route('cliente'))],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'string', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'notas' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return ['nif.unique' => 'Ya hay un cliente con ese NIF.'];
    }
}
