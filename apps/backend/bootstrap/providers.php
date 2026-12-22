<?php

declare(strict_types=1);

use App\Modules\Platform\Infrastructure\Providers\PlatformServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,

    // Modules (app/Modules/<Module>/Infrastructure/Providers)
    PlatformServiceProvider::class,
];
