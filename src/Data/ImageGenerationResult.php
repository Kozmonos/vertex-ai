<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Data;

final readonly class ImageGenerationResult
{
    /**
     * @param  array<string, mixed>  $rawResponse
     */
    public function __construct(
        public string $imageUrl,
        public array $rawResponse,
        public ?string $imageBase64 = null,
    ) {}
}
