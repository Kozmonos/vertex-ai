<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

use Kozmonos\VertexAi\Enums\AiCapability;
use Kozmonos\VertexAi\Enums\AiProvider;

final readonly class UsageRecord
{
    public function __construct(
        public AiProvider $provider,
        public AiCapability $capability,
        public string $modelConfigKeyOrId,
        public UsageMetrics $usage,
        public string $resolvedModelId,
    ) {}
}
