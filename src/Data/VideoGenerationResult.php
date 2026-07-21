<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Data;

final readonly class VideoGenerationResult
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public string $videoUrl,
        public array $rawResponse,
        public int $durationSeconds,
    ) {}
}
