<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Ninguna prueba sale a internet ni gasta la clave de la IA que haya en el .env.
        Http::preventStrayRequests();
        config(['services.groq.key' => null]);
    }
}
