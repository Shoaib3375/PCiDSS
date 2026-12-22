<?php

declare(strict_types=1);

namespace Tests\Security\Http;

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\DefinesApiTestRoutes;
use Tests\TestCase;

final class CorrelationIdTest extends TestCase
{
    use DefinesApiTestRoutes;

    private const string UUID_V7_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    protected function setUp(): void
    {
        parent::setUp();

        $this->defineApiTestRoutes(function (): void {
            Route::get('context', fn () => ['data' => ['correlation_id' => Context::get('correlation_id')]]);
        });
    }

    #[Test]
    public function a_uuid_v7_is_generated_when_the_client_sends_none(): void
    {
        $correlationId = (string) $this->getJson('/api/v1/_test/context')->headers->get('X-Correlation-ID');

        self::assertMatchesRegularExpression(self::UUID_V7_PATTERN, $correlationId);
    }

    #[Test]
    public function a_valid_client_uuid_is_kept_and_shared_with_logs_and_jobs(): void
    {
        $clientId = '0194F1C6-3F3A-7C2B-9E5D-2B6A1C9D8E7F';

        $this->getJson('/api/v1/_test/context', ['X-Correlation-ID' => $clientId])
            ->assertHeader('X-Correlation-ID', strtolower($clientId))
            ->assertJsonPath('data.correlation_id', strtolower($clientId));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function untrustedValues(): iterable
    {
        yield 'free text' => ['not-a-uuid'];
        yield 'log injection' => ["0194f1c6-3f3a-7c2b-9e5d-2b6a1c9d8e7f\nlevel=critical forged=true"];
        yield 'markup' => ['<script>alert(1)</script>'];
        yield 'oversized' => [str_repeat('a', 4096)];
    }

    #[Test]
    #[DataProvider('untrustedValues')]
    public function untrusted_client_values_are_replaced(string $value): void
    {
        $correlationId = (string) $this->getJson('/api/v1/_test/context', ['X-Correlation-ID' => $value])
            ->headers->get('X-Correlation-ID');

        self::assertMatchesRegularExpression(self::UUID_V7_PATTERN, $correlationId);
    }

    #[Test]
    public function error_responses_carry_the_same_id_in_header_and_body(): void
    {
        $response = $this->getJson('/api/v1/does-not-exist');

        $response->assertNotFound()
            ->assertJsonPath('error.correlation_id', $response->headers->get('X-Correlation-ID'));
    }
}
