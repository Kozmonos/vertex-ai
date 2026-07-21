<?php

declare(strict_types=1);

namespace Kozmonos\VertexAi\Usage;

final readonly class UsageMetrics
{
    public function __construct(
        public ?int $inputTokens = null,
        public ?int $outputTokens = null,
        public ?int $imageOutputTokens = null,
        public ?int $imageCount = null,
        public ?float $durationSeconds = null,
        public ?bool $withAudio = null,
    ) {}

    public function hasBillableUnits(): bool
    {
        return ($this->inputTokens ?? 0) > 0
            || ($this->outputTokens ?? 0) > 0
            || ($this->imageOutputTokens ?? 0) > 0
            || ($this->imageCount ?? 0) > 0
            || ($this->durationSeconds ?? 0.0) > 0.0;
    }

    /**
     * @return array<string, int|float|bool>
     */
    public function toStorageArray(): array
    {
        return array_filter([
            'input_tokens' => $this->inputTokens,
            'output_tokens' => $this->outputTokens,
            'image_output_tokens' => $this->imageOutputTokens,
            'image_count' => $this->imageCount,
            'duration_seconds' => $this->durationSeconds,
            'with_audio' => $this->withAudio,
        ], fn (mixed $value): bool => $value !== null);
    }
}
