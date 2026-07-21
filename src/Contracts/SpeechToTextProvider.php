<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Contracts;

use Kozmonos\VertexAi\Data\TranscriptResult;

interface SpeechToTextProvider
{
    public function transcribe(string $audioUrl): TranscriptResult;
}
