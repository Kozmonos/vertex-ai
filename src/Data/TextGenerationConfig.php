<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Data;

final readonly class TextGenerationConfig
{
    public function __construct(
        public ?int $maxOutputTokens = null,
        public ?string $thinkingLevel = 'minimal',
        public ?int $thinkingBudget = null,
        public float $temperature = 1.0,
    ) {}
}
