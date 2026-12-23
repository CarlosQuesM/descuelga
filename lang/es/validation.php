<?php

// Solo las reglas que usa la aplicación. Se amplía con cada formulario nuevo.
return [
    'required' => 'Falta :attribute.',
    'string' => 'Revisa :attribute: tiene que ser un texto.',
    'email' => 'Revisa :attribute: no parece una dirección válida.',

    'attributes' => [
        'email' => 'el correo electrónico',
        'password' => 'la contraseña',
    ],
];
