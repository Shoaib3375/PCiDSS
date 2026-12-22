<?php

declare(strict_types=1);

namespace App\Modules\Platform\Domain\Health;

enum HealthStatus: string
{
    case Pass = 'pass';
    case Fail = 'fail';
}
