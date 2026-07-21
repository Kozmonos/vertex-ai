<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Batch\Dispatch;

use Kozmonos\VertexAi\Enums\AiBatchDispatchMode;
use Kozmonos\VertexAi\Enums\AiCapability;

final class AiBatchDispatchModeResolver
{
    public function resolve(AiCapability $capability, int $promptCount, string $modelConfigKey): AiBatchDispatchMode
    {
        unset($modelConfigKey);

        if ($promptCount <= 1) {
            return AiBatchDispatchMode::OnDemand;
        }

        return match ($capability) {
            AiCapability::Video => AiBatchDispatchMode::QueueBatch,
            AiCapability::Text, AiCapability::Image => AiBatchDispatchMode::VertexBatch,
            default => AiBatchDispatchMode::QueueBatch,
        };
    }
}
