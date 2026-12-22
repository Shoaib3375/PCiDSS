<?php

declare(strict_types=1);

namespace Tests\Security\Http;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\Support\DefinesApiTestRoutes;
use Tests\TestCase;

final class ErrorDisclosureTest extends TestCase
{
    use DefinesApiTestRoutes;

    private const string SECRET_DETAIL = 'SQLSTATE[08006] password=hunter2 in /var/www/html/app/Internal.php';

    protected function setUp(): void
    {
        parent::setUp();

        $this->defineApiTestRoutes(function (): void {
            Route::get('explode', fn () => throw new RuntimeException(self::SECRET_DETAIL));
            Route::get('missing-model', fn () => throw (new ModelNotFoundException)->setModel(User::class, [42]));
        });
    }

    #[Test]
    public function server_errors_hide_exception_details_when_debug_is_off(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/v1/_test/explode');

        $response->assertInternalServerError()
            ->assertJsonPath('error.code', 'server_error')
            ->assertJsonPath('error.message', 'An unexpected error occurred.')
            ->assertJsonMissingPath('error.details');

        $body = (string) $response->getContent();
        self::assertStringNotContainsString('hunter2', $body);
        self::assertStringNotContainsString('Internal.php', $body);
        self::assertStringNotContainsString('trace', $body);
    }

    #[Test]
    public function not_found_errors_do_not_reveal_model_names(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/api/v1/_test/missing-model');

        $response->assertNotFound()->assertJsonPath('error.message', 'The requested resource was not found.');
        self::assertStringNotContainsString('User', (string) $response->getContent());
    }

    #[Test]
    public function exception_details_are_included_only_in_debug_mode(): void
    {
        config(['app.debug' => true]);

        $this->getJson('/api/v1/_test/explode')
            ->assertInternalServerError()
            ->assertJsonPath('error.details.debug.exception', RuntimeException::class)
            ->assertJsonPath('error.details.debug.message', self::SECRET_DETAIL);
    }
}
