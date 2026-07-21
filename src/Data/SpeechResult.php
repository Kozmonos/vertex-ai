<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Data;

final readonly class SpeechResult
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public string $audioUrl,
        public array $rawResponse = [],
        public ?string $audioBase64 = null,
        public ?float $durationSeconds = null,
    ) {}
}
