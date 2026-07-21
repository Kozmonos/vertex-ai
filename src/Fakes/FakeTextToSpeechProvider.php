<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Fakes;

use Kozmonos\VertexAi\Contracts\TextToSpeechProvider;
use Kozmonos\VertexAi\Data\SpeechResult;

final class FakeTextToSpeechProvider implements TextToSpeechProvider
{
    /** @var array<string, mixed>|null */
    public ?array $lastCall = null;

    public function __construct(
        private ?SpeechResult $result = null,
    ) {}

    public function setResult(SpeechResult $result): void
    {
        $this->result = $result;
    }

    public function synthesize(string $text, string $voiceId, ?string $instruction = null): SpeechResult
    {
        $this->lastCall = compact('text', 'voiceId', 'instruction');

        return $this->result ?? new SpeechResult(
            audioUrl: 'data:audio/mp3;base64,FAKE',
            rawResponse: ['fake' => true],
        );
    }
}
