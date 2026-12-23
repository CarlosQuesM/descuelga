<?php

namespace App\Http\Requests;

use App\Enums\CategoriaDocumento;
use App\Enums\TipoArchivo;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class DocumentoRequest extends FormRequest
{
    /** Vercel no deja pasar peticiones mucho mayores. */
    public const MAXIMO_KB = 4096;

    public function rules(): array
    {
        return [
            'archivo' => ['bail', 'required', 'file', 'max:'.self::MAXIMO_KB, function (string $campo, UploadedFile $archivo, Closure $fallo) {
                if (TipoArchivo::reconocer($archivo->getRealPath()) === null) {
                    $fallo('Ese archivo no se puede guardar. Sube un PDF, una foto JPG o PNG, o un Word (.docx).');
                }
            }],
            'nombre' => ['nullable', 'string', 'max:150'],
            'categoria' => ['required', Rule::enum(CategoriaDocumento::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'archivo.required' => 'Elige un archivo.',
            'archivo.max' => 'El archivo pesa demasiado. El máximo son 4 MB.',
            'archivo.uploaded' => 'El archivo no ha llegado entero. Comprueba que pesa menos de 4 MB.',
        ];
    }
}
