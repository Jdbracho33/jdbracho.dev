<?php

namespace Tests\Unit;

use Tests\TestCase;

class ConfigCorsValidoTest extends TestCase
{
    public function test_config_cors_retorna_array_y_no_bloquea_arranque(): void
    {
        $cors = config('cors');

        $this->assertIsArray($cors, 'config("cors") debe retornar un arreglo; un valor no arreglo rompe LoadConfiguration.');
    }

    public function test_config_cors_tiene_claves_requeridas(): void
    {
        $cors = config('cors');

        $this->assertArrayHasKey('paths', $cors);
        $this->assertArrayHasKey('allowed_methods', $cors);
        $this->assertArrayHasKey('allowed_origins', $cors);
        $this->assertArrayHasKey('allowed_headers', $cors);
        $this->assertArrayHasKey('supports_credentials', $cors);

        $this->assertIsArray($cors['paths']);
        $this->assertIsArray($cors['allowed_methods']);
        $this->assertIsArray($cors['allowed_origins']);
        $this->assertIsArray($cors['allowed_headers']);
    }

    public function test_config_cors_no_expone_credenciales_con_origen_comodin(): void
    {
        $cors = config('cors');

        $origenes = $cors['allowed_origins'] ?? [];
        $credenciales = $cors['supports_credentials'] ?? true;

        // Nunca permitir credenciales cuando el origen es comodin '*': reflejaría credenciales de cualquier origen.
        $this->assertFalse($credenciales, 'supports_credentials debe ser false cuando allowed_origins incluye "*".');
    }
}
