<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Data;

final readonly class TextGenerationResult
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public string $text,
        public array $rawResponse,
        public ?int $inputTokens = null,
        public ?int $outputTokens = null,
        public ?string $finishReason = null,
        public ?int $candidatesTokenCount = null,
        public ?int $thoughtsTokenCount = null,
    ) {}
}
