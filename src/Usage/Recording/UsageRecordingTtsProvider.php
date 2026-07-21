<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage\Recording;

use Kozmonos\VertexAi\Contracts\TextToSpeechProvider;
use Kozmonos\VertexAi\Contracts\UsageRecorder;
use Kozmonos\VertexAi\Data\SpeechResult;
use Kozmonos\VertexAi\Enums\AiCapability;
use Kozmonos\VertexAi\Enums\AiProvider;
use Kozmonos\VertexAi\Usage\AiUsageContext;
use Kozmonos\VertexAi\Usage\UsageMetrics;
use Kozmonos\VertexAi\Usage\UsageRecord;
use Kozmonos\VertexAi\Usage\VertexUsageMetadata;

final class UsageRecordingTtsProvider implements TextToSpeechProvider
{
    public function __construct(
        private readonly TextToSpeechProvider $inner,
        private readonly UsageRecorder $usageRecorder,
        private readonly AiProvider $provider,
        private readonly string $defaultModelId,
    ) {}

    public function synthesize(string $text, string $voiceId, ?string $instruction = null): SpeechResult
    {
        $result = $this->inner->synthesize($text, $voiceId, $instruction);

        $frame = AiUsageContext::current();
        $modelId = ($frame !== null && $frame->modelId !== null) ? $frame->modelId : $this->defaultModelId;
        $modelConfigKey = ($frame !== null && $frame->modelConfigKey !== null)
            ? $frame->modelConfigKey
            : $modelId;
        $usage = VertexUsageMetadata::fromResponse($result->rawResponse);

        if (! $usage->hasBillableUnits()) {
            $seconds = $result->durationSeconds;
            if ($seconds !== null) {
                $usage = new UsageMetrics(
                    inputTokens: max(1, (int) ceil(str_word_count($text) * 1.3)),
                    outputTokens: (int) round($seconds * 25),
                    durationSeconds: $seconds,
                );
            }
        }

        $this->usageRecorder->record(new UsageRecord(
            provider: $this->provider,
            capability: AiCapability::Tts,
            modelConfigKeyOrId: $modelConfigKey,
            usage: $usage,
            resolvedModelId: $modelId,
        ));

        return $result;
    }
}
