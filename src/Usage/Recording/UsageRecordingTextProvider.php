<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage\Recording;

use Kozmonos\VertexAi\Contracts\TextGenerationProvider;
use Kozmonos\VertexAi\Contracts\UsageRecorder;
use Kozmonos\VertexAi\Data\TextGenerationConfig;
use Kozmonos\VertexAi\Data\TextGenerationResult;
use Kozmonos\VertexAi\Enums\AiCapability;
use Kozmonos\VertexAi\Enums\AiProvider;
use Kozmonos\VertexAi\Support\AiModelRegistry;
use Kozmonos\VertexAi\Usage\UsageMetrics;
use Kozmonos\VertexAi\Usage\UsageRecord;
use Kozmonos\VertexAi\Usage\VertexUsageMetadata;

final class UsageRecordingTextProvider implements TextGenerationProvider
{
    public function __construct(
        private readonly TextGenerationProvider $inner,
        private readonly UsageRecorder $usageRecorder,
        private readonly AiModelRegistry $models,
        private readonly AiProvider $provider = AiProvider::Vertex,
    ) {}

    /**
     * @param  array<string, mixed>  $responseSchema
     */
    public function generateText(
        string $systemPrompt,
        string $userPrompt,
        string $modelId,
        array $responseSchema = [],
        ?string $imageBase64 = null,
        ?TextGenerationConfig $config = null,
    ): TextGenerationResult {
        $result = $this->inner->generateText($systemPrompt, $userPrompt, $modelId, $responseSchema, $imageBase64, $config);

        $usage = new UsageMetrics(
            inputTokens: $result->inputTokens,
            outputTokens: $result->outputTokens,
        );

        if (! $usage->hasBillableUnits()) {
            $usage = VertexUsageMetadata::fromResponse($result->rawResponse);
        }

        $this->usageRecorder->record(new UsageRecord(
            provider: $this->provider,
            capability: AiCapability::Text,
            modelConfigKeyOrId: $modelId,
            usage: $usage,
            resolvedModelId: $this->models->resolve('text', $modelId),
        ));

        return $result;
    }
}
