<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Data;

final readonly class TranscriptResult
{
    /**
     * @param  list<array{word: string, start: float, end: float}>  $words
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public string $transcript,
        public array $words = [],
        public array $rawResponse = [],
    ) {}
}
