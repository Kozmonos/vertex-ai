<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

use Kozmonos\VertexAi\Enums\UsageDispatchMode;

final readonly class AiUsageFrame
{
    /**
     * @param  array<string, int|string|null>  $scope
     */
    public function __construct(
        public ?UsageSubject $subject = null,
        public array $scope = [],
        public UsageDispatchMode $dispatchMode = UsageDispatchMode::OnDemand,
        public ?string $modelConfigKey = null,
        public ?string $modelId = null,
    ) {}
}
