<?php

// Solo las reglas que usa la aplicación. Se amplía con cada formulario nuevo.
return [
    'required' => 'Falta :attribute.',
    'required_unless' => 'Falta :attribute.',
    'required_with' => 'Falta :attribute.',
    'after_or_equal' => 'Revisa :attribute: ya ha pasado.',
    'date_format' => 'Revisa :attribute: no es válida.',
    'string' => 'Revisa :attribute: tiene que ser un texto.',
    'email' => 'Revisa :attribute: no parece una dirección válida.',
    'enum' => 'Elige una opción para :attribute.',
    'file' => 'Elige un archivo.',
    'max' => [
        'string' => 'Revisa :attribute: no puede pasar de :max caracteres.',
    ],

    'attributes' => [
        'autos' => 'el número de autos',
        'categoria' => 'el tipo de documento',
        'contrario' => 'la parte contraria',
        'correo' => 'el correo electrónico',
        'direccion' => 'la dirección',
        'email' => 'el correo electrónico',
        'estado' => 'el estado',
        'fecha' => 'la fecha',
        'hora' => 'la hora',
        'jurisdiccion' => 'la jurisdicción',
        'nif' => 'el NIF',
        'nombre' => 'el nombre',
        'notas' => 'las notas',
        'notas_internas' => 'lo que es solo para ti',
        'organo' => 'el juzgado',
        'password' => 'la contraseña',
        'pendiente' => 'lo que hay que hacer',
        'promesa' => 'lo que le has prometido',
        'punto' => 'lo que puedes contarle',
        'telefono' => 'el teléfono',
        'tipo' => 'el tipo de cliente',
        'titulo' => 'el asunto',
        'texto' => 'la nota',
    ],
];
