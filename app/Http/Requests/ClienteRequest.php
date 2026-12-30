<?php

namespace App\Http\Requests;

use App\Enums\TipoCliente;
use App\Support\Nif;
use App\Support\Texto;
use Closure;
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
            'nif' => ['bail', 'nullable', 'string', 'max:20', function (string $campo, string $nif, Closure $fallo) {
                if (! Nif::esValido($nif)) {
                    $fallo('Revisa el NIF: el número o la letra no son correctos. Si es un pasaporte, ponlo en las notas.');
                }
            }, Rule::unique('clientes')->ignore($this->route('cliente'))],
            // De 9 a 15 cifras, con prefijo o sin él y con los espacios que se quiera.
            'telefono' => ['nullable', 'string', 'max:30', 'regex:/^\+?(?:[\s().-]*\d){9,15}[\s.-]*$/'],
            'correo' => ['nullable', 'string', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'notas' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'nif.unique' => 'Ya hay un cliente con ese NIF.',
            'telefono.regex' => 'Revisa el teléfono: tiene que llevar al menos 9 números.',
        ];
    }
}
