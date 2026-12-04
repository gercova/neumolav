<?php

namespace Tests\Unit;

use App\Services\Radiology\MockRadiologyAiClient;
use PHPUnit\Framework\TestCase;

class MockRadiologyAiClientTest extends TestCase
{
    public function test_returns_normalized_contract_clearly_marked_as_simulation(): void
    {
        $result = (new MockRadiologyAiClient)->analyze('bytes', 'rx.png', 'image/png');

        $this->assertSame(
            ['hallazgos', 'calidad', 'version_modelo', 'tiempo_ms', 'id_solicitud', 'heatmap_png_base64', 'aviso'],
            array_keys($result)
        );
        $this->assertSame(MockRadiologyAiClient::MODEL_VERSION, $result['version_modelo']);
        $this->assertStringContainsString('SIMULACIÓN', $result['aviso']);
    }

    public function test_findings_have_zero_probability_and_are_not_flagged(): void
    {
        $result = (new MockRadiologyAiClient)->analyze('bytes', 'rx.png', 'image/png');

        $this->assertNotEmpty($result['hallazgos']);

        foreach ($result['hallazgos'] as $hallazgo) {
            $this->assertSame(0.0, $hallazgo['probabilidad']);
            $this->assertFalse($hallazgo['marcado']);
        }
    }
}
