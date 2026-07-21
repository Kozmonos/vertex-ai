<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage\Recording;

use Kozmonos\VertexAi\Contracts\ImageGenerationProvider;
use Kozmonos\VertexAi\Contracts\UsageRecorder;
use Kozmonos\VertexAi\Data\ImageGenerationResult;
use Kozmonos\VertexAi\Enums\AiCapability;
use Kozmonos\VertexAi\Enums\AiProvider;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Usage\UsageMetrics;
use Kozmonos\VertexAi\Usage\UsageRecord;
use Kozmonos\VertexAi\Usage\VertexUsageMetadata;

final class UsageRecordingImageProvider implements ImageGenerationProvider
{
    public function __construct(
        private readonly ImageGenerationProvider $inner,
        private readonly UsageRecorder $usageRecorder,
        private readonly AiModelRegistry $models,
        private readonly AiProvider $provider = AiProvider::Vertex,
    ) {}

    /**
     * @param  array<string, mixed>  $options
     */
    public function generateImage(
        string $prompt,
        string $modelId,
        string $aspectRatio,
        array $options = [],
    ): ImageGenerationResult {
        $result = $this->inner->generateImage($prompt, $modelId, $aspectRatio, $options);

        $usage = VertexUsageMetadata::fromResponse($result->rawResponse);
        $apiModelId = $this->models->resolve('image', $modelId);

        if (! $usage->hasBillableUnits()) {
            $usage = new UsageMetrics(
                imageCount: ($result->imageBase64 !== null || $result->imageUrl !== '') ? 1 : 0,
            );
        } elseif ($this->models->isGeminiImageModel($apiModelId) && $usage->imageOutputTokens === null) {
            $usage = new UsageMetrics(
                inputTokens: $usage->inputTokens,
                outputTokens: null,
                imageOutputTokens: $usage->outputTokens,
                imageCount: 1,
            );
        }

        $this->usageRecorder->record(new UsageRecord(
            provider: $this->provider,
            capability: AiCapability::Image,
            modelConfigKeyOrId: $modelId,
            usage: $usage,
            resolvedModelId: $apiModelId,
        ));

        return $result;
    }
}
