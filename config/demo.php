<?php

// Usuario de prueba. Los valores salen del entorno para que la contraseña no esté en el repositorio.
return [
    'nombre' => env('DEMO_NAME', 'Abogado de prueba'),
    'email' => env('DEMO_EMAIL'),
    'password' => env('DEMO_PASSWORD'),
];
