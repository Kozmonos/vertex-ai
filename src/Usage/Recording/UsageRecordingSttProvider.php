<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage\Recording;

use Kozmonos\VertexAi\Contracts\SpeechToTextProvider;
use Kozmonos\VertexAi\Contracts\UsageRecorder;
use Kozmonos\VertexAi\Data\TranscriptResult;
use Kozmonos\VertexAi\Enums\AiCapability;
use Kozmonos\VertexAi\Enums\AiProvider;
use Kozmonos\VertexAi\Usage\UsageMetrics;
use Kozmonos\VertexAi\Usage\UsageRecord;

final class UsageRecordingSttProvider implements SpeechToTextProvider
{
    public function __construct(
        private readonly SpeechToTextProvider $inner,
        private readonly UsageRecorder $usageRecorder,
        private readonly AiProvider $provider = AiProvider::Deepgram,
        private readonly string $defaultModelId = 'deepgram',
    ) {}

    public function transcribe(string $audioUrl): TranscriptResult
    {
        $result = $this->inner->transcribe($audioUrl);

        $duration = null;
        $words = $result->words;

        if ($words !== []) {
            $last = $words[array_key_last($words)];
            $duration = $last['end'];
        }

        $this->usageRecorder->record(new UsageRecord(
            provider: $this->provider,
            capability: AiCapability::Stt,
            modelConfigKeyOrId: $this->defaultModelId,
            usage: new UsageMetrics(durationSeconds: $duration),
            resolvedModelId: $this->defaultModelId,
        ));

        return $result;
    }
}
