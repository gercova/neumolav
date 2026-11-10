<?php

namespace Tests\Unit;

use App\Services\Radiology\MockRadiologyAiClient;
use Tests\TestCase;

class MockRadiologyAiClientTest extends TestCase
{
    private MockRadiologyAiClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = new MockRadiologyAiClient;
    }

    public function test_returns_required_keys(): void
    {
        $result = $this->client->predict('/dev/null', 'rx_torax');

        $this->assertArrayHasKey('hallazgos', $result);
        $this->assertArrayHasKey('confianza_global', $result);
        $this->assertArrayHasKey('tiempo_ms', $result);
        $this->assertArrayHasKey('modelo', $result);
        $this->assertArrayHasKey('nota', $result);
    }

    public function test_all_hallazgo_values_are_zero(): void
    {
        $result = $this->client->predict('/dev/null', 'rx_torax');

        foreach ($result['hallazgos'] as $key => $value) {
            $this->assertSame(0.0, $value, "Hallazgo '{$key}' should be 0.0");
        }
    }

    public function test_nota_is_a_non_empty_string(): void
    {
        $result = $this->client->predict('/dev/null', 'rx_torax');

        $this->assertIsString($result['nota']);
        $this->assertNotEmpty($result['nota']);
    }

    public function test_modelo_is_mock(): void
    {
        $result = $this->client->predict('/dev/null', 'rx_torax');

        $this->assertSame('mock', $result['modelo']);
    }

    public function test_confianza_global_is_zero(): void
    {
        $result = $this->client->predict('/dev/null', 'rx_torax');

        $this->assertSame(0.0, $result['confianza_global']);
    }
}
