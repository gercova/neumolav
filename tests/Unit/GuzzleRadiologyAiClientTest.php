<?php

namespace Tests\Unit;

use App\Exceptions\Radiology\RadiographNotEligibleException;
use App\Exceptions\Radiology\RadiologyServiceException;
use App\Services\Radiology\GuzzleRadiologyAiClient;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class GuzzleRadiologyAiClientTest extends TestCase
{
    /** @var array<int, array<string, mixed>> */
    private array $history = [];

    public function test_sends_multipart_image_with_secret_and_normalizes_response(): void
    {
        $client = $this->clientReturning(new Response(200, [], json_encode([
            'request_id' => 'abc-123',
            'model_version' => 'chexnet-1.2.0',
            'quality' => ['is_chest_xray' => true, 'score' => 0.91, 'details' => []],
            'findings' => [['label' => 'derrame_pleural', 'prob' => 0.64, 'threshold' => 0.5, 'flagged' => true]],
            'heatmap' => 'iVBORw0KGgo=',
            'inference_ms' => 812,
            'disclaimer' => 'SOLO APOYO DIAGNÓSTICO',
        ])));

        $result = $client->analyze('PNGDATA', 'radiografia-1', 'image/png');

        $this->assertSame([['etiqueta' => 'derrame_pleural', 'probabilidad' => 0.64, 'umbral' => 0.5, 'marcado' => true]], $result['hallazgos']);
        $this->assertSame('chexnet-1.2.0', $result['version_modelo']);
        $this->assertSame(812, $result['tiempo_ms']);
        $this->assertSame('abc-123', $result['id_solicitud']);
        $this->assertSame('iVBORw0KGgo=', $result['heatmap_png_base64']);

        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('/analyze', $request->getUri()->getPath());
        $this->assertSame('s3cret', $request->getHeaderLine('X-Service-Secret'));
        $this->assertStringContainsString('multipart/form-data', $request->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('PNGDATA', (string) $request->getBody());
    }

    public function test_not_chest_xray_rejection_is_not_eligible(): void
    {
        $client = $this->clientReturning(new Response(422, [], json_encode([
            'detail' => ['code' => 'NOT_CHEST_XRAY', 'message' => 'La imagen no parece ser una radiografía de tórax.'],
        ])));

        $this->expectException(RadiographNotEligibleException::class);
        $this->expectExceptionMessage('NOT_CHEST_XRAY: La imagen no parece ser una radiografía de tórax.');

        $client->analyze('x', 'f', 'image/png');
    }

    public function test_unsupported_media_is_not_eligible(): void
    {
        $this->expectException(RadiographNotEligibleException::class);

        $this->clientReturning(new Response(415, [], json_encode(['detail' => 'Tipo no soportado'])))->analyze('x', 'f', 'image/png');
    }

    public function test_unauthorized_is_a_service_error(): void
    {
        $this->expectException(RadiologyServiceException::class);

        $this->clientReturning(new Response(401))->analyze('x', 'f', 'image/png');
    }

    public function test_server_error_is_a_service_error(): void
    {
        $this->expectException(RadiologyServiceException::class);

        $this->clientReturning(new Response(503))->analyze('x', 'f', 'image/png');
    }

    public function test_connection_refused_is_a_service_error(): void
    {
        $this->expectException(RadiologyServiceException::class);

        $this->clientReturning(new ConnectException('refused', new Request('POST', '/analyze')))->analyze('x', 'f', 'image/png');
    }

    public function test_malformed_body_is_a_service_error(): void
    {
        $this->expectException(RadiologyServiceException::class);

        $this->clientReturning(new Response(200, [], '{"hallazgos": []}'))->analyze('x', 'f', 'image/png');
    }

    private function clientReturning(Response|\Throwable $response): GuzzleRadiologyAiClient
    {
        $stack = HandlerStack::create(new MockHandler([$response]));
        $stack->push(Middleware::history($this->history));

        return new GuzzleRadiologyAiClient(new Client(['handler' => $stack, 'base_uri' => 'http://127.0.0.1:8500']), 's3cret');
    }
}
