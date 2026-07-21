<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Data\SpeechResult;

interface TextToSpeechProvider
{
    public function synthesize(string $text, string $voiceId, ?string $instruction = null): SpeechResult;
}
