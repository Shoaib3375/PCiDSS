<?php

declare(strict_types=1);

namespace App\Modules\Platform\Infrastructure\Providers;

use App\Modules\Platform\Application\Queries\CheckSystemHealth;
use App\Modules\Platform\Domain\Health\HealthCheck;
use App\Modules\Platform\Infrastructure\Health\DatabaseHealthCheck;
use App\Modules\Platform\Infrastructure\Health\RedisHealthCheck;
use App\Shared\Infrastructure\Providers\ModuleServiceProvider;

final class PlatformServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag([DatabaseHealthCheck::class, RedisHealthCheck::class], HealthCheck::TAG);

        $this->app->when(CheckSystemHealth::class)
            ->needs('$checks')
            ->giveTagged(HealthCheck::TAG);
    }

    public function boot(): void
    {
        $this->registerApiRoutes(__DIR__.'/../../Presentation/Http/routes.php');
    }
}
