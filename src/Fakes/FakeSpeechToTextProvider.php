<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Fakes;

use Kozmonos\VertexAi\Contracts\SpeechToTextProvider;
use Kozmonos\VertexAi\Data\TranscriptResult;

final class FakeSpeechToTextProvider implements SpeechToTextProvider
{
    /** @var array<string, mixed>|null */
    public ?array $lastCall = null;

    public function __construct(
        private ?TranscriptResult $result = null,
    ) {}

    public function setResult(TranscriptResult $result): void
    {
        $this->result = $result;
    }

    public function transcribe(string $audioUrl): TranscriptResult
    {
        $this->lastCall = compact('audioUrl');

        return $this->result ?? new TranscriptResult(
            transcript: 'fake transcript',
            words: [],
            rawResponse: ['fake' => true],
        );
    }
}
