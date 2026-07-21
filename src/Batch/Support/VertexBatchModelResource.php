<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Support;

use Kozmonos\VertexAi\Support\AiModelRegistry;

final class VertexBatchModelResource
{
    public function __construct(
        private readonly AiModelRegistry $models,
    ) {}

    public function forCapability(string $capability, string $modelConfigKey): string
    {
        $resolved = $this->models->resolve($capability, $modelConfigKey);

        return str_starts_with($resolved, 'publishers/')
            ? $resolved
            : "publishers/google/models/{$resolved}";
    }
}
