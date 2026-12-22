<?php

declare(strict_types=1);

namespace App\Modules\Platform\Presentation\Http\Resources;

use App\Modules\Platform\Domain\Health\SystemHealth;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property SystemHealth $resource
 */
final class SystemHealthResource extends JsonResource
{
    /**
     * @return array{status: string, checks: array<string, string>}
     */
    public function toArray(Request $request): array
    {
        return $this->resource->toArray();
    }
}
