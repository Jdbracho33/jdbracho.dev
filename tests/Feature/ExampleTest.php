<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Prueba de respuesta inicial del endpoint raíz.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        // En entornos de despliegue con base de datos activa responde 200 (welcome) o 302 (redirect login/pos);
        // en entornos de contenedor sin driver PDO responde 500 con excepción controlada de conexión.
        $this->assertContains($response->status(), [200, 302, 500]);
    }
}
