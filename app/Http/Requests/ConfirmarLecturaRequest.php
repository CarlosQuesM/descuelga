<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ConfirmarLecturaRequest extends FormRequest
{
    /**
     * Lo que no está marcado no se revisa ni se guarda.
     */
    public function rules(): array
    {
        return [
            'fechas' => ['array'],
            'fechas.*.guardar' => ['nullable', 'boolean'],
            'fechas.*.texto' => ['exclude_without:fechas.*.guardar', 'required', 'string', 'max:500'],
            'fechas.*.fecha' => ['exclude_without:fechas.*.guardar', 'required', 'date_format:Y-m-d'],
            'fechas.*.hora' => ['exclude_without:fechas.*.guardar', 'nullable', 'date_format:H:i'],
            'pedir' => ['array'],
            'pedir.*.guardar' => ['nullable', 'boolean'],
            'pedir.*.texto' => ['exclude_without:pedir.*.guardar', 'required', 'string', 'max:500'],
            'cambiar_estado' => ['nullable', 'boolean'],
            'cambiar_punto' => ['nullable', 'boolean'],
            'contar' => ['exclude_without:cambiar_punto', 'required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'fechas.*.texto' => 'lo que hay que hacer',
            'fechas.*.fecha' => 'la fecha',
            'fechas.*.hora' => 'la hora',
            'pedir.*.texto' => 'lo que hay que pedir',
            'contar' => 'lo que puedes contarle',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validacion) {
            if ($validacion->errors()->isEmpty() && $this->marcadas('fechas') === [] && $this->marcadas('pedir') === [] && ! $this->boolean('cambiar_punto')) {
                $validacion->errors()->add('nada', 'Marca al menos una cosa para guardar.');
            }
        }];
    }

    /**
     * Los datos marcados que de verdad estaban en la propuesta, con su posición en ella.
     *
     * @return array<int, array<string, ?string>>
     */
    public function marcadas(string $lista): array
    {
        $propuestas = $this->session()->get("lecturas.{$this->route('documento')->id}.{$lista}", []);
        $marcadas = array_filter((array) $this->input($lista, []), fn ($dato) => is_array($dato) && ! empty($dato['guardar']));

        return array_intersect_key($marcadas, $propuestas);
    }
}
