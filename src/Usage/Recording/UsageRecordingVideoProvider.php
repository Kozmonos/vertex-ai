<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage\Recording;

use Kozmonos\VertexAi\Contracts\UsageRecorder;
use Kozmonos\VertexAi\Contracts\VideoGenerationProvider;
use Kozmonos\VertexAi\Data\VideoGenerationResult;
use Kozmonos\VertexAi\Enums\AiCapability;
use Kozmonos\VertexAi\Enums\AiProvider;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Usage\UsageMetrics;
use Kozmonos\VertexAi\Usage\UsageRecord;

final class UsageRecordingVideoProvider implements VideoGenerationProvider
{
    public function __construct(
        private readonly VideoGenerationProvider $inner,
        private readonly UsageRecorder $usageRecorder,
        private readonly AiModelRegistry $models,
        private readonly AiProvider $provider = AiProvider::Vertex,
    ) {}

    public function generateVideo(
        string $prompt,
        string $modelId,
        int $durationSeconds,
        array $options = [],
    ): VideoGenerationResult {
        $result = $this->inner->generateVideo($prompt, $modelId, $durationSeconds, $options);

        $this->usageRecorder->record(new UsageRecord(
            provider: $this->provider,
            capability: AiCapability::Video,
            modelConfigKeyOrId: $modelId,
            usage: new UsageMetrics(
                durationSeconds: (float) $result->durationSeconds,
                withAudio: false,
            ),
            resolvedModelId: $this->models->resolve('video', $modelId),
        ));

        return $result;
    }
}
